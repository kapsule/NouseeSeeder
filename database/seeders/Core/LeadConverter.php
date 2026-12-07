<?php

/*
 * This file is part of the Nousee Seeder package.
 *
 * (c) 2026 Nousee Solutions — Developed by Nousee Solutions
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */
/**
 * Conversión del 30% de los leads (no convertidos) vía vtws_convertlead
 * nativo, con timeline de fechas coherente. Los IDs generados se detectan
 * por delta de crmid (la función no los devuelve).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

use DateTimeImmutable;

final class LeadConverter
{
    /** Proporción de los leads creados en esta ejecución que se convierten. */
    private const CONVERSION_RATIO = 0.3;

    /** Días máximos entre la creación del lead y su conversión. */
    private const MAX_DAYS_TO_CONVERT = 90;

    private CrmentityBackdater $backdater;

    public function __construct(CrmentityBackdater $backdater)
    {
        $this->backdater = $backdater;
    }

    /**
     * Convierte ~30% de los leads no convertidos conocidos por el pipeline.
     *
     * @return int Número de leads convertidos.
     */
    public function convertRunLeads(SeedContext $ctx): int
    {
        $candidates = $this->unconvertedKnownLeads($ctx);
        $target = (int) floor(count($candidates) * self::CONVERSION_RATIO);
        if ($target < 1) {
            return 0;
        }

        $converted = 0;
        for ($i = 0; $i < $target; $i++) {
            $key = array_rand($candidates);
            $leadId = (int) $candidates[$key];
            unset($candidates[$key]);

            try {
                $this->convertOne($ctx, $leadId);
                $converted++;
            } catch (\Throwable $e) {
                global $log;
                if (isset($log) && method_exists($log, 'error')) {
                    $log->error(sprintf('[Seeder] LeadConverter lead #%d: %s', $leadId, $e->getMessage()));
                }
            }
        }
        return $converted;
    }

    // ── Internos ────────────────────────────────────────────────────────────

    /**
     * Leads NO convertidos conocidos por el pipeline (precargados + creados
     * en la ejecución).
     *
     * @return array<int, int>
     */
    private function unconvertedKnownLeads(SeedContext $ctx): array
    {
        $knownLeads = $ctx->idsOf('Leads');
        if ($knownLeads === []) {
            return [];
        }

        // IDs ya validados como int por el propio seeder.
        $ids = implode(',', array_map('intval', $knownLeads));
        $result = $ctx->db()->pquery(
            "SELECT leadid FROM vtiger_leaddetails WHERE converted = 0 AND leadid IN ({$ids})",
            []
        );
        $unconverted = [];
        while ($row = $result->FetchRow()) {
            $unconverted[] = (int) $row['leadid'];
        }
        return $unconverted;
    }

    /**
     * Convierte un lead y aplica la timeline de fechas coherente.
     */
    private function convertOne(SeedContext $ctx, int $leadId): void
    {
        $leadCreated = $this->leadCreatedTime($ctx, $leadId);
        $conversionMoment = $this->conversionMoment($ctx, $leadCreated);

        // Snapshot de crmids para detectar lo que cree la conversión.
        $before = [];
        foreach (['Accounts', 'Contacts', 'Potentials'] as $module) {
            $before[$module] = $this->maxCrmid($ctx, $module);
        }

        // Recuperamos el lead para pasar el 'company' real: sin él el dedupe
        // nativo de cuentas no puede reutilizar cuentas existentes.
        $leadWsId = $ctx->toWsId('Leads', $leadId);
        $lead = \vtws_retrieve($leadWsId, $ctx->user());

        $faker = $ctx->faker();
        $element = [
            'leadId' => $leadWsId,
            'assignedTo' => $ctx->randomUserWsId(),
            'transferRelatedRecordsTo' => 'Contacts',
            'entities' => [
                'Accounts' => [
                    'name' => 'Accounts',
                    'create' => true,
                    'accountname' => (string) ($lead['company'] ?? ''),
                ],
                'Contacts' => ['name' => 'Contacts', 'create' => true],
                'Potentials' => [
                    'name' => 'Potentials',
                    'create' => true,
                    // Obligatorios de Potentials por si el mapeo no los cubre;
                    // los valores no vacíos se fusionan tras el mapeo nativo.
                    'potentialname' => 'Oportunidad ' . $faker->int(1000, 9999),
                    'sales_stage' => $this->firstSalesStage($ctx),
                    'closingdate' => $faker->futureDate(90),
                    'amount' => $faker->float(1500, 95000, 0),
                ],
            ],
        ];

        \vtws_convertlead($element, $ctx->user());

        if ($conversionMoment === null) {
            return; // Lead creado hoy: sin margen temporal, quedan fechas nativas.
        }

        // Los registros generados nacen en el momento de la conversión.
        foreach (['Accounts', 'Contacts', 'Potentials'] as $module) {
            foreach ($this->newCrmids($ctx, $module, $before[$module]) as $crmid) {
                $modified = $faker->modificationAfter($conversionMoment);
                $this->backdater->backdate(
                    $crmid,
                    $conversionMoment,
                    $modified ?? $conversionMoment,
                    $modified !== null ? $ctx->randomUserId() : null
                );
                $ctx->registerId($module, $crmid);
            }
        }

        // El lead conserva createdtime y pasa modifiedtime = momento de conversión.
        $this->backdater->backdate($leadId, $leadCreated, $conversionMoment);
    }

    /**
     * @return array<int, int>
     */
    private function newCrmids(SeedContext $ctx, string $module, int $before): array
    {
        $result = $ctx->db()->pquery(
            'SELECT crmid FROM vtiger_crmentity WHERE setype = ? AND crmid > ? AND deleted = 0',
            [$module, $before]
        );
        $ids = [];
        while ($row = $result->FetchRow()) {
            $ids[] = (int) $row['crmid'];
        }
        return $ids;
    }

    /**
     * maxCrmid
     * @param SeedContext $ctx
     * @param string $module
     * @return int
     */
    private function maxCrmid(SeedContext $ctx, string $module): int
    {
        $result = $ctx->db()->pquery(
            'SELECT COALESCE(MAX(crmid), 0) AS m FROM vtiger_crmentity WHERE setype = ?',
            [$module]
        );
        return (int) $result->FetchRow()['m'];
    }

    /**
     * leadCreatedTime
     * @param SeedContext $ctx
     * @param int $leadId
     * @return DateTimeImmutable
     */
    private function leadCreatedTime(SeedContext $ctx, int $leadId): ?DateTimeImmutable
    {
        $result = $ctx->db()->pquery(
            'SELECT createdtime FROM vtiger_crmentity WHERE crmid = ?',
            [$leadId]
        );
        $row = $result->FetchRow();
        if ($row === false || !isset($row['createdtime'])) {
            return null;
        }
        return new DateTimeImmutable((string) $row['createdtime']);
    }

    /**
     * Momento de conversión: entre 1 hora y MAX_DAYS_TO_CONVERT después de la
     * creación del lead, sin exceder el presente.
     */
    private function conversionMoment(SeedContext $ctx, ?DateTimeImmutable $leadCreated): ?DateTimeImmutable
    {
        if ($leadCreated === null) {
            return null;
        }
        $now = time();
        $maxOffset = min(self::MAX_DAYS_TO_CONVERT * 86400, $now - $leadCreated->getTimestamp());
        if ($maxOffset < 3600) {
            return null; // Menos de una hora de margen: sin backdating posible.
        }
        $ts = $leadCreated->getTimestamp() + $ctx->faker()->int(1, (int) $maxOffset);
        return (new DateTimeImmutable())->setTimestamp(min($ts, $now));
    }

    /**
     * firstSalesStage
     * @param SeedContext $ctx
     * @return string
     */
    private function firstSalesStage(SeedContext $ctx): string
    {
        $result = $ctx->db()->pquery(
            'SELECT sales_stage FROM vtiger_sales_stage ORDER BY sortorderid LIMIT 1',
            []
        );
        $row = $result->FetchRow();
        return $row !== false && isset($row['sales_stage'])
            ? (string) $row['sales_stage']
            : 'Prospecting';
    }
}
