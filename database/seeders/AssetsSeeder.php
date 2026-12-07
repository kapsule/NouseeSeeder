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
 * Seeder de Activos (fase 5). Depende de Products y SalesOrder.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class AssetsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Assets';
    }

    /**
     * fieldsToFill
     * @return array<int, string>
     */
    protected function fieldsToFill(): array
    {
        return [
            'assetname',
            'assigned_user_id',
            'account',
            'product',
            'salesorder_id',
            'serialnumber',
            'datesold',
            'dateinservice',
            'assetstatus',
            'description',
        ];
    }
}
