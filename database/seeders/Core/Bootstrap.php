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
 * Autoloader PSR-4 y utilidades CLI.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

use Users;

final class Bootstrap
{
    private const PHP_MIN_VERSION = '8.3';

    /**
     * Mapeo PSR-4 namespace → directorio bajo database/ (prefijo más largo primero).
     */
    private const NAMESPACE_MAP = [
        'Nousee\\Database\\Seeders\\Core\\' => '/seeders/Core/',
        'Nousee\\Database\\Seeders\\' => '/seeders/',
        'Nousee\\Database\\Factories\\' => '/factories/',
    ];

    /**
     * Registra el autoloader del seeder. Llamar antes de usar cualquier clase.
     */
    public static function init(): void
    {
        spl_autoload_register(static function (string $class): void {
            // Este fichero vive en database/seeders/Core/ → database/ está 2 niveles arriba.
            $databaseDir = dirname(__DIR__, 2);

            foreach (self::NAMESPACE_MAP as $prefix => $dir) {
                if (!str_starts_with($class, $prefix)) {
                    continue;
                }
                $relative = substr($class, strlen($prefix));
                $path = $databaseDir . $dir . str_replace('\\', '/', $relative) . '.php';
                if (is_file($path)) {
                    require_once $path;
                }
                return;
            }
        });
    }

    /**
     * Carga el usuario CRM que ejecutará las operaciones webservice.
     * Requiere el runtime ya arrancado (vtiger-runtime.php).
     */
    public static function currentUser(int $userId): Users
    {
        $user = new Users();
        $currentUser = $user->retrieveCurrentUserInfoFromFile($userId);

        if ($currentUser === null || (int) ($currentUser->id ?? 0) === 0) {
            throw new \RuntimeException("No se pudo cargar el usuario CRM con id '{$userId}'.");
        }

        // Muchos handlers y workflows esperan $current_user como global.
        global $current_user;
        $current_user = $currentUser;

        return $user;
    }

    /**
     * Construye el contexto compartido de la ejecución.
     */
    public static function createContext(Users $user, CliOptions $options): SeedContext
    {
        return new SeedContext($user, $options);
    }

    /**
     * Raíz del CRM (build/seeder/src → build/seeder → build → raíz).
     */
    public static function crmRoot(): string
    {
        return dirname(__DIR__, 3);
    }

    /**
     * Valida la versión de PHP contra el requisito del proyecto.
     */
    public static function validatePhpVersion(): void
    {
        if (version_compare(PHP_VERSION, self::PHP_MIN_VERSION, '<')) {
            throw new \RuntimeException(
                'Se requiere PHP ' . self::PHP_MIN_VERSION . '+ (actual: ' . PHP_VERSION . ').'
            );
        }
    }

    /**
     * Envoltorio de color ANSI para la salida CLI.
     */
    public static function color(string $text, string $colorCode): string
    {
        if (getenv('NO_COLOR') !== false || getenv('SEEDER_NO_COLOR') !== false) {
            return $text;
        }
        // Sin TTY no hay colores (pipes, logs). posix puede no estar cargado.
        $isTty = function_exists('posix_isatty')
            ? (posix_isatty(STDOUT) || posix_isatty(STDERR))
            : PHP_SAPI === 'cli';
        if (!$isTty) {
            return $text;
        }
        return "\e[{$colorCode}m{$text}\e[0m";
    }
}
