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
 * Seeder de Hitos de proyecto (fase 7). Depende de Projects.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class ProjectMilestoneSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'ProjectMilestone';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'projectmilestonename',
            'assigned_user_id',
            'projectid',
            'projectmilestonedate',
            'projectmilestonestatus',
            'projectmilestonetype',
        ];
    }
}
