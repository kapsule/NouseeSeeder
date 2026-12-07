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
 * Seeder de Cuentas (módulo maestro, fase 1).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class AccountsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Accounts';
    }

    /**
     * fieldsToFill
     * @return array<int, string>
     */
    protected function fieldsToFill(): array
    {
        return [
            'accountname',
            'assigned_user_id',
            'account_type',
            'industry',
            'phone',
            'fax',
            'website',
            'email1',
            'billing_street',
            'billing_city',
            'billing_state',
            'billing_postalcode',
            'billing_country',
            'shipping_street',
            'shipping_city',
            'shipping_state',
            'shipping_country',
            'employees',
            'annual_revenue',
            'description',
        ];
    }
}
