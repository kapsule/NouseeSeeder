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
 * Salida CLI con formato: banner, progreso por módulo y resumen final.
 * Los métodos son "mudos" en dry-run parcial (no duplican métricas).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

use Nousee\Database\Seeders\Core\Bootstrap;

final class ProgressPrinter
{
    /** Cronómetro de la fase en curso (para ETA). */
    private float $phaseStart = 0.0;

    /**
     * banner
     * @param string $text
     * @return void
     */
    public function banner(string $text): void
    {
        echo Bootstrap::color(str_repeat('=', 70) . "\n  {$text}\n" . str_repeat('=', 70) . "\n", '96');
    }

    /**
     * section
     * @param string $text
     * @return void
     */
    public function section(string $text): void
    {
        echo "\n" . Bootstrap::color("── {$text}", '36') . "\n";
        $this->phaseStart = microtime(true);
    }

    /**
     * info
     * @param string $text
     * @return void
     */
    public function info(string $text): void
    {
        echo Bootstrap::color($text . "\n", '90');
    }

    /**
     * ok
     * @param string $text
     * @return void
     */
    public function ok(string $text): void
    {
        echo Bootstrap::color('  ✓ ' . $text . "\n", '32');
    }

    /**
     * warn
     * @param string $text
     * @return void
     */
    public function warn(string $text): void
    {
        echo Bootstrap::color('  ⚠ ' . $text . "\n", '33');
    }

    /**
     * error
     * @param string $text
     * @return void
     */
    public function error(string $text): void
    {
        echo Bootstrap::color('  ✗ ' . $text . "\n", '31');
    }

    /**
     * Línea de progreso en la misma fila: [=====>    ] 250/500 (ETA 00:35)
     */
    public function tick(int $done, int $total): void
    {
        if ($total <= 0) {
            return;
        }
        $percent = (int) floor(($done / $total) * 100);
        $barLength = 30;
        $filled = (int) floor($barLength * $done / $total);
        $bar = str_repeat('=', $filled) . ($done < $total ? '>' . str_repeat(' ', max(0, $barLength - $filled - 1)) : '');

        $elapsed = microtime(true) - $this->phaseStart;
        $rate = $done > 0 ? $elapsed / $done : 0.0;
        $eta = max(0, (int) round($rate * ($total - $done)));

        fwrite(STDOUT, sprintf(
            "\r  [%s] %d/%d (%d%%, ETA %s)   ",
            Bootstrap::color($bar, '32'),
            $done,
            $total,
            $percent,
            $this->formatDuration($eta)
        ));

        if ($done >= $total) {
            fwrite(STDOUT, "\n");
        }
    }

    /**
     * Tabla resumen final: módulo, creados, fallidos, tiempo.
     *
     * @param array<string, array{created: int, failed: int, seconds: float}> $stats
     */
    public function summary(array $stats): void
    {
        echo "\n" . Bootstrap::color(str_repeat('─', 70), '90') . "\n";
        printf("  %-20s %10s %10s %10s\n", 'Módulo', 'Creados', 'Fallidos', 'Tiempo');
        echo Bootstrap::color(str_repeat('─', 70), '90') . "\n";

        $totalCreated = 0;
        $totalFailed = 0;
        $totalSeconds = 0.0;

        foreach ($stats as $module => $stat) {
            printf(
                "  %-20s %10d %10d %9.1fs\n",
                $module,
                $stat['created'],
                $stat['failed'],
                $stat['seconds']
            );
            $totalCreated += $stat['created'];
            $totalFailed += $stat['failed'];
            $totalSeconds += $stat['seconds'];
        }

        echo Bootstrap::color(str_repeat('─', 70), '90') . "\n";
        printf("  %-20s %10d %10d %9.1fs\n", 'TOTAL', $totalCreated, $totalFailed, $totalSeconds);

        if ($totalFailed > 0) {
            $this->warn("Ha habido {$totalFailed} fallos. Revisa el log para más detalle.");
        }
        echo "\n";
    }

    /**
     * formatDuration
     * @param int $seconds
     * @return string
     */
    private function formatDuration(int $seconds): string
    {
        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }
}
