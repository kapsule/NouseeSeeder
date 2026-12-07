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
 * Parseo y validación de argumentos CLI del seeder.
 *
 * Formato soportado: --clave=valor y flags booleanos (--force, --dry-run, --help).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

final class CliOptions
{
    /** Registros a crear por módulo. */
    public int $count = 500;

    /** Semilla del generador aleatorio (reproducibilidad). */
    public int $seed = 20261128;

    /** Lista de módulos (nombres seeder, ej: Accounts,Contacts). Vacío = todos. */
    public array $modules = [];

    /** Usuario CRM propietario de las operaciones webservice. */
    public int $userId = 1;

    /** Ventana de días hacia atrás para el backdating de fechas (--spread). */
    public int $spread = 180;

    /** Permite añadir datos a una BD que ya tiene registros. */
    public bool $force = false;

    /** Genera datos sin escribir en BD. */
    public bool $dryRun = false;

    /** Muestra la ayuda. */
    public bool $help = false;

    /**
     * fromArgv
     * @param array $argv
     * @return self
     */
    public static function fromArgv(array $argv): self
    {
        $options = new self();

        foreach (array_slice($argv, 1) as $arg) {
            $name = ltrim($arg, '-');
            $value = null;

            if (str_contains($arg, '=')) {
                [$name, $value] = explode('=', ltrim($arg, '-'), 2);
            }

            switch ($name) {
                case 'count':
                    $options->count = self::assertPositiveInt($value ?? '', 'count');
                    break;
                case 'seed':
                    $options->seed = self::assertPositiveInt($value ?? '', 'seed');
                    break;
                case 'modules':
                    $options->modules = self::parseModuleList($value ?? '');
                    break;
                case 'user':
                    $options->userId = self::assertPositiveInt($value ?? '', 'user');
                    break;
                case 'spread':
                    $options->spread = self::assertPositiveInt($value ?? '', 'spread');
                    break;
                case 'force':
                    $options->force = true;
                    break;
                case 'dry-run':
                    $options->dryRun = true;
                    break;
                case 'help':
                    $options->help = true;
                    break;
                default:
                    throw new \InvalidArgumentException("Argumento desconocido: '{$arg}'. Usa --help.");
            }
        }

        return $options;
    }

    /**
     * Lista de módulos solicitados (solo trim: los nombres canónicos son
     * camelCase — PriceBooks, SalesOrder — y se comparan case-insensitive
     * contra el pipeline).
     */
    private static function parseModuleList(string $raw): array
    {
        $names = array_filter(array_map('trim', explode(',', $raw)));
        if ($names === []) {
            throw new \InvalidArgumentException('--modules está vacío. Ejemplo: --modules=Accounts,Contacts');
        }
        return array_values($names);
    }

    /**
     * assertPositiveInt
     * @param string $value
     * @param string $name
     * @return int
     */
    private static function assertPositiveInt(string $value, string $name): int
    {
        if (!ctype_digit($value) || (int) $value < 1) {
            throw new \InvalidArgumentException("--{$name} debe ser un entero positivo (recibido: '{$value}').");
        }
        return (int) $value;
    }

    /**
     * printHelp
     * @return void
     */
    public static function printHelp(): void
    {
        echo <<<TXT
Nousee Seeder — Rellena la BD con datos ficticios para demos (vía webservice nativo).

Uso (desde la raíz del CRM, como artisan en Laravel):
  ./seeder [opciones]

Opciones:
  --count=N        Registros por módulo (por defecto 500).
  --modules=A,B    Siembra solo esos módulos (respetando dependencias del pipeline).
  --seed=N         Semilla RNG para resultados reproducibles (por defecto 20261128).
  --spread=N       Días hacia atrás para repartir las fechas de creación
                   (backdating en crmentity; por defecto 180).
  --force          Permite ejecutarse aunque ya existan registros en módulos destino.
  --dry-run        Simula la generación sin escribir nada en la BD.
  --help           Muestra esta ayuda.

Nota: se crean siempre 10 usuarios demo y el 30% de los leads sembrados se
convierte a Contacto/Cuenta/Oportunidad (comportamiento interno fijo).

Ejemplos:
  ./seeder --dry-run
  ./seeder --count=50 --modules=Accounts,Contacts,HelpDesk
  ./seeder --count=500 --force


TXT;
    }
}
