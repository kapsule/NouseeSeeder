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
 * Seeder de Productos (módulo maestro, fase 1). Sus IDs alimentan las líneas
 * de Quote/SO/PO/Invoice y los Assets.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class ProductsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Products';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'productname',
            'assigned_user_id',
            'productcategory',
            'manufacturer',
            'part_number',
            'unit_price',
            'purchase_cost',
            'commissionrate',
            'usageunit',
            'qtyinstock',
            'weight',
            'description',
        ];
    }
}
