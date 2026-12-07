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
 * Contexto compartido de la ejecución del seeder.
 *
 * Transporta entre seeders: el usuario CRM, los IDs de registros ya creados
 * (para que módulos posteriores referencien a anteriores) y los ids de
 * entidad webservice.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

use Nousee\Database\Factories\FakeDataFactory;
use PearDatabase;
use Users;

final class SeedContext
{
    private PearDatabase $db;

    private Users $user;

    private CliOptions $options;

    private FakeDataFactory $faker;

    /** @var array<int, int> IDs de usuarios CRM activos. */
    private array $activeUserIds = [];

    /** @var array<string, array<int, int>> IDs numéricos creados por módulo. */
    private array $createdIds = [];

    /** @var array<string, array<int, int>> IDs creados en ESTA ejecución (excluye precarga de BD). */
    private array $runCreatedIds = [];

    /** @var array<string, int> id de entidad webservice por módulo (vtiger_ws_entity). */
    private array $wsEntityIds = [];

    /** Moneda base como webservice id ("21x1"), resuelta perezosamente. */
    private ?string $baseCurrencyWsId = null;

    public function __construct(Users $user, CliOptions $options)
    {
        global $adb;
        $this->db = $adb;
        $this->user = $user;
        $this->options = $options;
        $this->faker = new FakeDataFactory($options->seed);
        $this->loadActiveUsers();
    }

    /**
     * user
     * @return Users
     */
    public function user(): Users
    {
        return $this->user;
    }

    /**
     * options
     * @return CliOptions
     */
    public function options(): CliOptions
    {
        return $this->options;
    }

    /**
     * faker
     * @return FakeDataFactory
     */
    public function faker(): FakeDataFactory
    {
        return $this->faker;
    }

    /**
     * db
     * @return PearDatabase
     */
    public function db(): PearDatabase
    {
        return $this->db;
    }

    /**
     * IDs de usuarios CRM activos (para métricas y reparto).
     *
     * @return array<int, int>
     */
    public function activeUserIds(): array
    {
        return $this->activeUserIds;
    }

    /**
     * Usuario CRM activo aleatorio (id numérico).
     */
    public function randomUserId(): int
    {
        return (int) $this->faker->pick($this->activeUserIds);
    }

    /**
     * Usuario CRM activo aleatorio como webservice id ("19x3").
     */
    public function randomUserWsId(): string
    {
        return $this->toWsId('Users', $this->randomUserId());
    }

    /**
     * Moneda base (vtiger_currency_info) como webservice id ("21x1").
     * Currency es una entidad "actor" que no se siembra: siempre existe.
     */
    public function baseCurrencyWsId(): string
    {
        if ($this->baseCurrencyWsId === null) {
            $result = $this->db->pquery(
                'SELECT id FROM vtiger_currency_info WHERE deleted = 0 ORDER BY id LIMIT 1',
                []
            );
            $row = $result->FetchRow();
            if ($row === false || !isset($row['id'])) {
                throw new \RuntimeException('No hay moneda base configurada en vtiger_currency_info.');
            }
            $this->baseCurrencyWsId = $this->toWsId('Currency', (int) $row['id']);
        }
        return $this->baseCurrencyWsId;
    }

    /**
     * Registra un registro creado para uso de seeders posteriores.
     */
    public function registerId(string $module, int $recordId): void
    {
        $this->createdIds[$module][] = $recordId;
    }

    /**
     * Marca un registro creado en ESTA ejecución (los precargados de BD no cuentan).
     * La usa, por ejemplo, el conversor de leads para actuar solo sobre lo nuevo.
     */
    public function markCreated(string $module, int $recordId): void
    {
        $this->runCreatedIds[$module][] = $recordId;
    }

    /**
     * IDs creados en esta ejecución para un módulo.
     *
     * @return array<int, int>
     */
    public function runCreatedIdsOf(string $module): array
    {
        return $this->runCreatedIds[$module] ?? [];
    }

    /**
     * Recarga la lista de usuarios activos (tras crear usuarios demo).
     */
    public function reloadActiveUsers(): void
    {
        $this->activeUserIds = [];
        $this->loadActiveUsers();
    }

    /**
     * IDs numéricos ya creados de un módulo.
     *
     * @return array<int, int>
     */
    public function idsOf(string $module): array
    {
        return $this->createdIds[$module] ?? [];
    }

    /**
     * Registro aleatorio ya creado de un módulo (id numérico) o null si vacío.
     */
    public function randomIdOf(string $module): ?int
    {
        $ids = $this->idsOf($module);
        return $ids === [] ? null : (int) $this->faker->pick($ids);
    }

    /**
     * Registro aleatorio ya creado como webservice id ("6x42") o null.
     */
    public function randomWsIdOf(string $module): ?string
    {
        $id = $this->randomIdOf($module);
        return $id === null ? null : $this->toWsId($module, $id);
    }

    /**
     * Convierte módulo + id numérico a webservice id ("6x42").
     */
    public function toWsId(string $module, int $recordId): string
    {
        return $this->webserviceEntityId($module) . 'x' . $recordId;
    }

    /**
     * Id de entidad webservice de un módulo (cacheado).
     */
    public function webserviceEntityId(string $module): int
    {
        if (!isset($this->wsEntityIds[$module])) {
            $result = $this->db->pquery(
                'SELECT id FROM vtiger_ws_entity WHERE name = ? LIMIT 1',
                [$module]
            );
            $row = $result->FetchRow();
            if ($row === false || !isset($row['id'])) {
                throw new \RuntimeException("El módulo '{$module}' no está registrado en vtiger_ws_entity.");
            }
            $this->wsEntityIds[$module] = (int) $row['id'];
        }
        return $this->wsEntityIds[$module];
    }

    /**
     * Carga los usuarios activos una única vez.
     */
    private function loadActiveUsers(): void
    {
        $result = $this->db->pquery(
            "SELECT id FROM vtiger_users WHERE deleted = 0 AND status = 'Active' ORDER BY id",
            []
        );
        while ($row = $result->FetchRow()) {
            $this->activeUserIds[] = (int) $row['id'];
        }
        if ($this->activeUserIds === []) {
            throw new \RuntimeException('No hay usuarios activos en la BD; el seeder no puede asignar propietarios.');
        }
    }
}
