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
 * Orquestador de la siembra: define el orden de dependencias, ejecuta el
 * safety check y lanza cada seeder con métricas.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\CliOptions;
use Nousee\Database\Seeders\Core\CrmentityBackdater;
use Nousee\Database\Seeders\Core\LeadConverter;
use Nousee\Database\Seeders\Core\FieldValueGenerator;
use Nousee\Database\Seeders\Core\SeedContext;
use Nousee\Database\Seeders\Core\ProgressPrinter;
use Nousee\Database\Seeders\Core\SeedStats;

final class Pipeline
{
    /**
     * Orden de ejecución respetando dependencias (maestros → comerciales →
     * ofertas → pedidos → facturas → servicio → proyectos → otros).
     *
     * @var array<class-string<AbstractSeeder>>
     */
    private const SEEDERS = [
        UsersSeeder::class,       // Fase 0: propietarios para el resto de seeders
        AccountsSeeder::class,
        ContactsSeeder::class,
        ProductsSeeder::class,
        ServicesSeeder::class,
        VendorsSeeder::class,
        LeadsSeeder::class,
        PotentialsSeeder::class,
        QuotesSeeder::class,
        SalesOrderSeeder::class,
        PurchaseOrderSeeder::class,
        InvoiceSeeder::class,
        AssetsSeeder::class,
        HelpDeskSeeder::class,
        ServiceContractsSeeder::class,
        ModCommentsSeeder::class,
        ProjectSeeder::class,
        ProjectMilestoneSeeder::class,
        ProjectTaskSeeder::class,
        PriceBooksSeeder::class,
        DocumentsSeeder::class,
    ];

    private SeedContext $ctx;

    private ProgressPrinter $progress;

    private FieldValueGenerator $generator;

    private CrmentityBackdater $backdater;

    /** @var array<string, array{created: int, failed: int, seconds: float}> */
    private array $summary = [];

    public function __construct(SeedContext $ctx, ProgressPrinter $progress)
    {
        $this->ctx = $ctx;
        $this->progress = $progress;
        $this->generator = new FieldValueGenerator($ctx);
        $this->backdater = new CrmentityBackdater($ctx->db());
    }

    /** Módulos que no bloquean el safety check: siempre tienen registros de sistema. */
    private const SYSTEM_MODULES_SKIP_CHECK = ['Users'];

    /**
     * Comprueba que los módulos destino estén vacíos. Devuelve la lista de
     * módulos "sucios" (vacía si todo está limpio o si --force).
     *
     * @param array<string> $moduleFilter Filtro opcional de módulos.
     * @return array<string>
     */
    public function safetyCheck(bool $force, array $moduleFilter = []): array
    {
        if ($force) {
            return [];
        }

        $dirty = [];
        foreach ($this->seederInstances($moduleFilter) as $seeder) {
            // 'Users' existe en cualquier instalación (admin): no bloquear.
            if (in_array($seeder->module(), self::SYSTEM_MODULES_SKIP_CHECK, true)) {
                continue;
            }
            $count = $this->moduleRecordCount($seeder->module());
            if ($count > 0) {
                $dirty[$seeder->module()] = $count;
            }
        }

        foreach ($dirty as $module => $count) {
            $this->progress->warn(sprintf('%s ya tiene %d registros.', $module, $count));
        }
        return array_keys($dirty);
    }

    /**
     * Ejecuta el pipeline completo (o la simulación si --dry-run).
     */
    public function run(bool $dryRun): void
    {
        $instances = $this->seederInstances($this->ctx->options()->modules);

        if ($dryRun) {
            // En simulación no hay vtws_create: registramos IDs sintéticos para
            // que las referencias entre módulos se resuelvan en las muestras.
            $this->registerSyntheticIds($instances);
            foreach ($instances as $seeder) {
                $this->dryRunModule($seeder);
            }
            return;
        }

        $this->preloadExistingIds();

        foreach ($instances as $seeder) {
            $module = $seeder->module();
            $this->progress->section("Sembrando {$module}…");
            $stats = $seeder->seed($this->ctx);
            $this->collect($module, $stats);
        }

        if ($this->instancesIncludeLeads($instances)) {
            $this->convertRunLeads();
        }
    }

    /**
     * ¿Hay Leads en el alcance de esta ejecución?
     * La conversión solo aplica cuando se ha trabajado con Leads.
     *
     * @param array<int, AbstractSeeder> $instances
     */
    private function instancesIncludeLeads(array $instances): bool
    {
        foreach ($instances as $seeder) {
            if ($seeder->module() === 'Leads') {
                return true;
            }
        }
        return false;
    }

    /**
     * Conversión automática del 30% de los leads creados.
     * Solo actúa si el pipeline ha creado Leads (no-op en el resto de casos;
     * en dry-run no se llega aquí).
     */
    private function convertRunLeads(): void
    {
        $converted = (new LeadConverter($this->backdater))->convertRunLeads($this->ctx);
        if ($converted > 0) {
            $this->progress->ok(sprintf(
                'Leads convertidos a Contacto/Cuenta/Oportunidad: %d (30%% de los sembrados)',
                $converted
            ));
        }
    }

    /**
     * Carga los IDs ya existentes en BD de TODOS los módulos del pipeline.
     * Imprescindible en ejecuciones parciales con --modules y coherente con
     * ejecuciones --force sobre datos existentes.
     */
    private function preloadExistingIds(): void
    {
        foreach (self::SEEDERS as $seederClass) {
            /** @var AbstractSeeder $seeder */
            $module = (new $seederClass())->module();
            $result = $this->ctx->db()->pquery(
                'SELECT crmid FROM vtiger_crmentity WHERE setype = ? AND deleted = 0 LIMIT 10000',
                [$module]
            );
            while ($row = $result->FetchRow()) {
                $this->ctx->registerId($module, (int) $row['crmid']);
            }
        }
    }

    /**
     * Fase final: regenerar user_privileges y sharing rules (permisos).
     * Es la misma llamada nativa que usa el botón "Recalcular" de Sharing Access.
     */
    public function recalculateSharingRules(): void
    {
        $this->progress->section('Recalculando permisos y sharing rules…');
        require_once 'include/utils/UserInfoUtil.php';
        \RecalculateSharingRules();
        $this->progress->ok('user_privileges/ y user-sharing-rules/ regenerados para todos los usuarios activos.');
    }

    /**
     * printSummary
     * @return void
     */
    public function printSummary(): void
    {
        $this->progress->summary($this->summary);
    }

    // ── Internos ────────────────────────────────────────────────────────────

    /**
     * Instancia los seeders solicitados (filtro por nombre de módulo) en orden
     * de dependencia.
     *
     * @param array<string> $moduleFilter
     * @return array<int, AbstractSeeder>
     */
    private function seederInstances(array $moduleFilter): array
    {
        $filterLower = array_map('strtolower', $moduleFilter);
        $instances = [];
        foreach (self::SEEDERS as $seederClass) {
            /** @var AbstractSeeder $seeder */
            $seeder = new $seederClass();
            $seeder->setGenerator($this->generator);
            $seeder->setBackdater($this->backdater);

            if ($moduleFilter !== [] && !in_array(strtolower($seeder->module()), $filterLower, true)) {
                continue;
            }
            $instances[] = $seeder;
        }

        if ($moduleFilter !== [] && $instances === []) {
            throw new \InvalidArgumentException(
                'Ninguno de los módulos solicitados existe en el pipeline: ' . implode(', ', $moduleFilter)
            );
        }
        return $instances;
    }

    /**
     * Registros existentes de un módulo (tabla base).
     */
    private function moduleRecordCount(string $module): int
    {
        $moduleInstance = \Vtiger_Module::getInstance($module);
        $baseTable = $moduleInstance->basetable ?? '';
        if ($baseTable === '' || $baseTable === false) {
            return 0;
        }
        $result = $this->ctx->db()->pquery("SELECT COUNT(*) AS c FROM {$baseTable}", []);
        $row = $result->FetchRow();
        return (int) ($row['c'] ?? 0);
    }

    /**
     * Muestra 3 registros de ejemplo por módulo sin escribir nada.
     */
    private function dryRunModule(AbstractSeeder $seeder): void
    {
        $this->progress->section("[DRY-RUN] {$seeder->module()} — muestras");
        foreach ($seeder->sample(3, $this->ctx) as $index => $record) {
            echo "  " . json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
        }
    }

    /**
     * Registra IDs sintéticos (1..N) por módulo para las muestras de dry-run.
     *
     * @param array<int, AbstractSeeder> $instances
     */
    private function registerSyntheticIds(array $instances): void
    {
        foreach ($instances as $seeder) {
            for ($i = 1, $n = max(10, $this->ctx->options()->count); $i <= $n; $i++) {
                $this->ctx->registerId($seeder->module(), $i);
            }
        }
    }

    /**
     * collect
     * @param string $module
     * @param SeedStats $stats
     * @return void
     */
    private function collect(string $module, SeedStats $stats): void
    {
        $this->summary[$module] = [
            'created' => $stats->created,
            'failed' => $stats->failed,
            'seconds' => $stats->seconds,
        ];

        if ($stats->failed === 0) {
            $this->progress->ok(sprintf('%s: %d registros en %.1fs', $module, $stats->created, $stats->seconds));
        } else {
            $this->progress->warn(sprintf(
                '%s: %d creados, %d fallos en %.1fs',
                $module,
                $stats->created,
                $stats->failed,
                $stats->seconds
            ));
        }
    }
}
