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
 * Seeder de Leads (potenciales entrantes, fase 2).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class LeadsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Leads';
    }

    /**
     * fieldsToFill
     * @return array<int, string>
     */
    protected function fieldsToFill(): array
    {
        return [
            'firstname',
            'lastname',
            'company',
            'assigned_user_id',
            'email',
            'phone',
            'mobile',
            'website',
            'leadsource',
            'leadstatus',
            'rating',
            'noofemployees',
            'annualrevenue',
            'city',
            'state',
            'country',
            'street',
            'description',
        ];
    }
}
