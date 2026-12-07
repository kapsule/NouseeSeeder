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
 * Seeder de Servicios (módulo maestro, fase 1).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class ServicesSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Services';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'servicename',
            'assigned_user_id',
            'servicecategory',
            'unit_price',
            'purchase_cost',
            'commissionrate',
            'discontinued',
            'description',
        ];
    }
}
