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
 * Seeder de Proyectos (fase 7).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class ProjectSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Project';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'projectname',
            'assigned_user_id',
            'linktoaccountscontacts',
            'startdate',
            'targetenddate',
            'projectstatus',
            'projectpriority',
            'projecttype',
            'description',
        ];
    }
}
