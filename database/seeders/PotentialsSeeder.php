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
 * Seeder de Oportunidades (fase 2). Referencia cuentas/contactos ya sembrados.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class PotentialsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Potentials';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'potentialname',
            'assigned_user_id',
            'related_to',
            'amount',
            'closingdate',
            'sales_stage',
            'probability',
            'nextstep',
            'description',
        ];
    }
}
