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
 * Contrato de un seeder de módulo.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\SeedContext;
use Nousee\Database\Seeders\Core\SeedStats;

interface SeederInterface
{
    /**
     * Nombre del módulo VTiger (igual que en vtiger_ws_entity).
     */
    public function module(): string;

    /**
     * Ejecuta la siembra del módulo.
     */
    public function seed(SeedContext $ctx): SeedStats;

    /**
     * Muestra registros de ejemplo para --dry-run (sin insertar).
     *
     * @return array<int, array<string, mixed>>
     */
    public function sample(int $howMany, SeedContext $ctx): array;
}
