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
 * Seeder de Documentos (fase 8). Registros con enlace externo (filelocationtype
 * 'E') para no depender de ficheros físicos en el disco del CRM.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\SeedContext;

final class DocumentsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Documents';
    }

    /**
     * fieldsToFill
     * @return array<int, string>
     */
    protected function fieldsToFill(): array
    {
        return [
            'notes_title',
            'assigned_user_id',
            'notecontent',
            'fileversion',
        ];
    }

    /**
     * customize
     * @param array<string, mixed> $record
     * @param int $index
     * @param SeedContext $ctx
     * @return array<string, mixed>
     */
    protected function customize(array $record, int $index, SeedContext $ctx): array
    {
        // Documento tipo "enlace externo": sin fichero físico asociado.
        $record['filelocationtype'] = 'E';
        $record['filestatus'] = '1';
        $record['filename'] = 'documento-demo-' . $ctx->faker()->int(1000, 9999) . '.pdf';
        return $record;
    }
}
