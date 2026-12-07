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
 * Seeder de Comentarios (fase 6). Comentarios repartidos sobre los tickets
 * ya creados — dan vida a las demos de soporte.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\SeedContext;

final class ModCommentsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'ModComments';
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
        // related_to admite varias entidades; lo fijamos a tickets para que
        // los comentarios aparezcan en el hilo del HelpDesk.
        $ticketWsId = $ctx->randomWsIdOf('HelpDesk');
        if ($ticketWsId !== null) {
            $record['related_to'] = $ticketWsId;
        }
        return $record;
    }
}
