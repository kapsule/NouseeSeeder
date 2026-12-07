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
 * Seeder base: encapsula el bucle común (generar registro → vtws_create →
 * registrar ID → progreso → contabilizar fallos). Los seeders concretos solo
 * declaran el módulo y los campos concretos que quieren rellenar.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\SeederInterface;
use Nousee\Database\Seeders\Core\FieldValueGenerator;
use Nousee\Database\Seeders\Core\CrmentityBackdater;
use Nousee\Database\Seeders\Core\SeedContext;
use Nousee\Database\Seeders\Core\ProgressPrinter;
use Nousee\Database\Seeders\Core\SeedStats;
use WebServiceException;

abstract class AbstractSeeder implements SeederInterface
{
    /** Reintentos por registro (p. ej. al chocar con chequeos de duplicados). */
    protected const MAX_ATTEMPTS = 3;

    protected FieldValueGenerator $generator;

    protected ?CrmentityBackdater $backdater = null;

    public function __construct()
    {
        // El generador y el backdater se inyectan vía Pipeline al instanciar.
    }

    /**
     * @param FieldValueGenerator $generator
     * @return void
     */
    public function setGenerator(FieldValueGenerator $generator): void
    {
        $this->generator = $generator;
    }

    /**
     * @param CrmentityBackdater $backdater
     * @return void
     */
    public function setBackdater(CrmentityBackdater $backdater): void
    {
        $this->backdater = $backdater;
    }

    /**
     * Campos extra (no obligatorios) que este módulo quiere rellenar.
     *
     * @return array<string>
     */
    protected function fieldsToFill(): array
    {
        return [];
    }

    /**
     * Personalización por registro (LineItems, fechas encadenadas, etc.).
     *
     * @param array<string, mixed> $record
     */
    protected function customize(array $record, int $index, SeedContext $ctx): array
    {
        return $record;
    }

    /**
     * seed
     * @param SeedContext $ctx
     * @return SeedStats
     */
    public function seed(SeedContext $ctx): SeedStats
    {
        $stats = new SeedStats();
        $total = $ctx->options()->count;
        $module = $this->module();
        $start = microtime(true);

        for ($i = 1; $i <= $total; $i++) {
            // Si un registro choca con una validación (ej: duplicados al añadir datos con --force),
            // se vuelve a generar con otros valores.
            for ($attempt = 1; ; $attempt++) {
                try {
                    $record = $this->generator->buildRecord(
                        $module,
                        $this->fieldsToFill(),
                        fn (array $r): array => $this->customize($r, $i, $ctx)
                    );

                    $wsRecord = \vtws_create($module, $record, $ctx->user());

                    [$entity, $numericId] = \vtws_getIdComponents((string) ($wsRecord['id'] ?? ''));
                    $ctx->registerId($module, (int) $numericId);
                    $ctx->markCreated($module, (int) $numericId);
                    $this->backdateRecord($ctx, (int) $numericId);
                    $stats->created++;
                    break;
                } catch (WebServiceException $e) {
                    $this->handleFailure($ctx, $module, $i, $attempt, $e->getMessage(), $stats);
                    if ($attempt >= self::MAX_ATTEMPTS) {
                        break;
                    }
                } catch (\Throwable $e) {
                    $this->handleFailure($ctx, $module, $i, $attempt, $e->getMessage(), $stats);
                    if ($attempt >= self::MAX_ATTEMPTS) {
                        break;
                    }
                }
            }
        }

        $stats->seconds = round(microtime(true) - $start, 2);
        return $stats;
    }

    /**
     * handleFailure
     * @param SeedContext $ctx
     * @param string $module
     * @param int $index
     * @param int $attempt
     * @param string $message
     * @param SeedStats $stats
     * @return void
     */
    private function handleFailure(SeedContext $ctx, string $module, int $index, int $attempt, string $message, SeedStats $stats): void
    {
        if ($attempt < self::MAX_ATTEMPTS) {
            return;
        }
        $stats->failed++;
        $this->logFailure($ctx, $module, $index, $message);
    }

    /**
     * backdateRecord
     * @param SeedContext $ctx
     * @param int $crmid
     * @return void
     */
    private function backdateRecord(SeedContext $ctx, int $crmid): void
    {
        if ($this->backdater === null) {
            return;
        }

        $faker = $ctx->faker();
        $created = $faker->pastDateTime($ctx->options()->spread);
        $modified = $faker->modificationAfter($created);

        if ($modified === null) {
            $this->backdater->backdate($crmid, $created, $created);
            return;
        }
        $this->backdater->backdate($crmid, $created, $modified, $ctx->randomUserId());
    }

    /**
     * sample
     * @param int $howMany
     * @param SeedContext $ctx
     * @return array<string, mixed>
     */
    public function sample(int $howMany, SeedContext $ctx): array
    {
        $samples = [];
        for ($i = 1; $i <= $howMany; $i++) {
            try {
                $record = $this->customize(
                    $this->generator->buildRecord($this->module(), $this->fieldsToFill()),
                    $i,
                    $ctx
                );

                // Preview del backdating que aplicaría en ejecución real.
                $faker = $ctx->faker();
                $created = $faker->pastDateTime($ctx->options()->spread);
                $modified = $faker->modificationAfter($created) ?? $created;
                $record['__createdtime__'] = $created->format('Y-m-d H:i:s');
                $record['__modifiedtime__'] = $modified->format('Y-m-d H:i:s');

                $samples[] = $record;
            } catch (\Throwable $e) {
                $samples[] = ['__error__' => $e->getMessage()];
            }
        }
        return $samples;
    }

    /**
     * logFailure
     * @param SeedContext $ctx
     * @param string $module
     * @param int $index
     * @param string $message
     * @return void
     */
    protected function logFailure(SeedContext $ctx, string $module, int $index, string $message): void
    {
        global $log;
        if (isset($log) && method_exists($log, 'error')) {
            $log->error(sprintf('[Seeder] %s #%d: %s', $module, $index, $message));
        }
    }
}
