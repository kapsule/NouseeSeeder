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
 * Backdating de fechas (createdtime/modifiedtime) de registros recién
 * creados. UPDATE directo autorizado, siempre filtrado por crmid y con
 * prepared statements.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

use DateTimeImmutable;
use PearDatabase;

final class CrmentityBackdater
{
    private PearDatabase $db;

    public function __construct(PearDatabase $db)
    {
        $this->db = $db;
    }

    /**
     * Fija las fechas de creación/modificación del registro indicado.
     * $modifiedBy solo se escribe cuando el registro tiene modificación
     * simulada (usuario distinto al propietario).
     */
    public function backdate(
        int $crmid,
        DateTimeImmutable $created,
        DateTimeImmutable $modified,
        ?int $modifiedBy = null
    ): void {
        $withAuthor = $modifiedBy !== null && $modifiedBy > 0;

        $sql = $withAuthor
            ? 'UPDATE vtiger_crmentity SET createdtime = ?, modifiedtime = ?, modifiedby = ? WHERE crmid = ?'
            : 'UPDATE vtiger_crmentity SET createdtime = ?, modifiedtime = ? WHERE crmid = ?';

        $params = $withAuthor
            ? [
                $created->format('Y-m-d H:i:s'),
                $modified->format('Y-m-d H:i:s'),
                $modifiedBy,
                $crmid,
            ]
            : [
                $created->format('Y-m-d H:i:s'),
                $modified->format('Y-m-d H:i:s'),
                $crmid,
            ];

        $this->db->pquery($sql, $params);
    }
}
