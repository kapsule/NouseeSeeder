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
 * Seeder de Pedidos de venta (fase 4, inventario con LineItems).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\SeedContext;

final class SalesOrderSeeder extends AbstractSeeder
{
    use InventoryLineItems;

    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'SalesOrder';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'subject',
            'assigned_user_id',
            'account_id',
            'contact_id',
            'quote_id',
            'sostatus',
            'duedate',
            'carrier',
            'billing_street',
            'billing_city',
            'billing_state',
            'billing_country',
            'description',
        ];
    }

    /**
     * customize
     * @param array $record
     * @param int $index
     * @param SeedContext $ctx
     * @return array
     */
    protected function customize(array $record, int $index, SeedContext $ctx): array
    {
        return $this->addLineItems($record, $ctx);
    }
}
