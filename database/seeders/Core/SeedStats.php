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
 * Métricas de una ejecución de siembra.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

final class SeedStats
{
    public int $created = 0;

    public int $failed = 0;

    public float $seconds = 0.0;

    /**
     * merge
     * @param self $other
     * @return void
     */
    public function merge(self $other): void
    {
        $this->created += $other->created;
        $this->failed += $other->failed;
        $this->seconds += $other->seconds;
    }
}
