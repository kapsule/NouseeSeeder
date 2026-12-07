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
 * Nousee Seeder — entry point CLI. Uso: ./seeder --help
 */

declare(strict_types=1);

// Solo CLI: bloquea cualquier ejecución vía HTTP (defensa en profundidad).
if (PHP_SAPI !== 'cli') {
    throw new RuntimeException('Este comando solo puede ejecutarse por CLI.');
}

require_once __DIR__ . '/Core/Bootstrap.php';

use Nousee\Database\Seeders\Core\Bootstrap;
use Nousee\Database\Seeders\Core\CliOptions;
use Nousee\Database\Seeders\Core\ProgressPrinter;
use Nousee\Database\Seeders\Pipeline;
use Nousee\Database\Seeders\UsersSeeder;

// Punto de entrada CLI: todo error no controlado acaba aquí de forma controlada.
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, Bootstrap::color("\n[ERROR] " . $e->getMessage() . "\n", '31'));
    if (getenv('SEEDER_DEBUG') === '1') {
        fwrite(STDERR, $e->getTraceAsString() . "\n");
    }
    exit(1);
});

Bootstrap::init();

$options = CliOptions::fromArgv($argv);

if ($options->help) {
    CliOptions::printHelp();
    exit(0);
}

Bootstrap::validatePhpVersion();

// Runtime VTiger en scope GLOBAL (obligatorio para que config.inc.php/DB
// compartan las mismas globales que verá PearDatabase). Ver vtiger-runtime.php.
require_once __DIR__ . '/Core/vtiger-runtime.php';

$progress = new ProgressPrinter();
$progress->banner('Nousee Seeder — Datos demo para VTigerCRM/Nousee');

// Usuario CRM propietario de las operaciones webservice.
$user = Bootstrap::currentUser($options->userId);
$context = Bootstrap::createContext($user, $options);

$progress->info(sprintf(
    'Usuarios activos: %d | Usuarios demo a crear: %d | Registros/módulo: %d | Ventana fechas: %dd | Semilla RNG: %d%s',
    count($context->activeUserIds()),
    UsersSeeder::DEMO_USERS,
    $options->count,
    $options->spread,
    $options->seed,
    $options->dryRun ? ' | DRY-RUN (no se escribe nada)' : ''
));

$pipeline = new Pipeline($context, $progress);

// Guardrail: bloquear si hay datos previos salvo --force.
$blocked = $pipeline->safetyCheck($options->force, $options->modules);
if ($blocked !== []) {
    $progress->error('Se han encontrado registros previos en: ' . implode(', ', $blocked));
    $progress->error('Ejecuta con --force si quieres añadir datos sobre los existentes.');
    exit(2);
}

$pipeline->run($options->dryRun);

if (!$options->dryRun) {
    $pipeline->recalculateSharingRules();
}

$pipeline->printSummary();

exit(0);
