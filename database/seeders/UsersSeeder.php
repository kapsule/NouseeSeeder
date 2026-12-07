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
 * Usuarios demo (fase 0): vía capa modelo CRM (Users_Record_Model::save)
 * porque Users no está en vtiger_ws_entity. Corre primero y recarga la lista
 * de usuarios activos. Idempotente; 10 fijos (DEMO_USERS).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\SeedContext;
use Nousee\Database\Seeders\Core\SeedStats;

final class UsersSeeder extends AbstractSeeder
{
    /**
     * Usuarios demo creados en cada ejecución. Estandarización del equipo:
     * sin opción CLI (el set de parámetros queda congelado).
     */
    public const DEMO_USERS = 10;

    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Users';
    }

    /**
     * seed
     * @param SeedContext $ctx
     * @return SeedStats
     */
    public function seed(SeedContext $ctx): SeedStats
    {
        $stats = new SeedStats();
        $start = microtime(true);
        $total = self::DEMO_USERS;

        if ($total < 1) {
            return $stats;
        }

        $roles = $this->availableRoles($ctx);
        $printedPasswords = [];

        for ($i = 1; $i <= $total; $i++) {
            try {
                $firstName = $ctx->faker()->firstName();
                $lastName = $ctx->faker()->lastName();
                $userName = $this->transliterate("demo.{$firstName}.{$lastName}") . '.' . $i;
                $email = $ctx->faker()->email($firstName . ' ' . $lastName);

                if ($this->userExists($ctx, $userName, $email)) {
                    continue; // Ya existe: idempotencia, no es fallo.
                }

                // Contraseña siempre aleatoria (CSPRNG): impresa una vez en
                // consola y no persistida en ningún sitio.
                $password = $ctx->faker()->randomPassword();
                $printedPasswords[] = sprintf('%s => %s', $userName, $password);

                $recordModel = \Users_Record_Model::getCleanInstance('Users');
                $recordModel->set('user_name', $userName);
                $recordModel->set('user_password', $password);
                $recordModel->set('confirm_password', $password);
                $recordModel->set('first_name', $firstName);
                $recordModel->set('last_name', $lastName);
                $recordModel->set('email1', $email);
                $recordModel->set('roleid', $ctx->faker()->pick($roles));
                $recordModel->set('is_admin', 'off');
                $recordModel->set('status', 'Active');
                $recordModel->set('title', $ctx->faker()->jobTitle());
                $recordModel->set('department', $ctx->faker()->department());
                $recordModel->set('phone_work', $ctx->faker()->phone());
                $recordModel->save();

                $userId = (int) $recordModel->getId();
                if ($userId < 1) {
                    throw new \RuntimeException('save() no devolvió id de usuario.');
                }

                $ctx->registerId('Users', $userId);
                $ctx->markCreated('Users', $userId);
                $this->backdateUser($ctx, $userId);
                $stats->created++;
            } catch (\Throwable $e) {
                $stats->failed++;
                $this->logFailure($ctx, 'Users', $i, $e->getMessage());
            }
        }

        if ($printedPasswords !== []) {
            echo "  Contraseñas aleatorias generadas (no se mostrarán de nuevo):\n";
            foreach ($printedPasswords as $line) {
                echo "    {$line}\n";
            }
        }

        // Los demás seeders reparten propietarios: incluir los nuevos usuarios.
        $ctx->reloadActiveUsers();
        $stats->seconds = round(microtime(true) - $start, 2);
        return $stats;
    }

    /**
     * Vista previa para --dry-run (sin creación ni password real).
     *
     * @return array<int, array<string, mixed>>
     */
    public function sample(int $howMany, SeedContext $ctx): array
    {
        $samples = [];
        for ($i = 1; $i <= $howMany; $i++) {
            $firstName = $ctx->faker()->firstName();
            $lastName = $ctx->faker()->lastName();
            $samples[] = [
                'user_name' => $this->transliterate("demo.{$firstName}.{$lastName}") . '.' . $i,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email1' => $ctx->faker()->email($firstName . ' ' . $lastName),
                'roleid' => '(aleatorio entre roles no raíz)',
                'is_admin' => 'off',
                'status' => 'Active',
                'title' => $ctx->faker()->jobTitle(),
                '__password__' => 'aleatoria por usuario (se imprime en consola)',
            ];
        }
        return $samples;
    }

    // ── Internos ────────────────────────────────────────────────────────────

    /**
     * Roles disponibles para usuarios demo: todos menos la raíz
     * ('H1'/'Organisation', reservada al propietario del CRM).
     *
     * @return array<string>
     */
    private function availableRoles(SeedContext $ctx): array
    {
        $result = $ctx->db()->pquery(
            "SELECT roleid FROM vtiger_role WHERE parentrole != 'H1' ORDER BY depth",
            []
        );
        $roles = [];
        while ($row = $result->FetchRow()) {
            $roles[] = (string) $row['roleid'];
        }
        if ($roles === []) {
            throw new \RuntimeException('No hay roles disponibles en vtiger_role.');
        }
        return $roles;
    }

    /**
     * ¿Existe ya un usuario con ese user_name o email?
     */
    private function userExists(SeedContext $ctx, string $userName, string $email): bool
    {
        $result = $ctx->db()->pquery(
            'SELECT COUNT(*) AS c FROM vtiger_users WHERE user_name = ? OR email1 = ?',
            [$userName, $email]
        );
        return ((int) $result->FetchRow()['c']) > 0;
    }

    /**
     * Los usuarios deben preceder a los datos: los situamos en la franja
     * [spread, spread+30] días atrás (antes de que comience la actividad).
     */
    private function backdateUser(SeedContext $ctx, int $userId): void
    {
        if ($this->backdater === null) {
            return;
        }
        $spread = $ctx->options()->spread;
        $created = $ctx->faker()->pastDateTime($spread + 30, $spread);
        $this->backdater->backdate($userId, $created, $created);
    }

    /**
     * Translitera a ASCII para user_name (los logins no admiten acentos).
     */
    private function transliterate(string $text): string
    {
        $ascii = (string) iconv('UTF-8', 'ASCII//TRANSLIT', $text);
        $ascii = strtolower((string) preg_replace('/[^a-zA-Z0-9.]/', '', $ascii));
        return $ascii !== '' ? $ascii : 'demo.user';
    }
}
