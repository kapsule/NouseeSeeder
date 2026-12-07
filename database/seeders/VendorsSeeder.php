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
 * Seeder de Proveedores (módulo maestro, fase 1).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class VendorsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Vendors';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'vendorname',
            'assigned_user_id',
            'email',
            'phone',
            'website',
            'glacct',
            'addresslevel2', // ciudad (uitype 27 en installs nuevos) o street clásico
            'description',
        ];
    }
}
