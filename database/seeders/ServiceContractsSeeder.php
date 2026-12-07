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
 * Seeder de Contratos de servicio (fase 6).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class ServiceContractsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'ServiceContracts';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'assigned_user_id',
            'related_to',
            'contract_status',
            'contract_type',
            'progress',
            'start_date',
            'end_date',
            'used_units',
            'total_units',
            'description',
        ];
    }
}
