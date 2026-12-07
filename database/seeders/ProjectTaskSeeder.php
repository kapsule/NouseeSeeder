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
 * Seeder de Tareas de proyecto (fase 7). Depende de ProjectMilestone.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class ProjectTaskSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'ProjectTask';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'projecttaskname',
            'assigned_user_id',
            'projectid',
            'projectmilestoneid',
            'startdate',
            'enddate',
            'projecttaskstatus',
            'projecttaskpriority',
            'projecttaskhours',
            'projecttaskprogress',
        ];
    }
}
