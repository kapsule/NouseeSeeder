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
 * Trait compartido por los módulos de inventario (Quotes, SalesOrder,
 * PurchaseOrder, Invoice): añade LineItems con productos ya sembrados.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\SeedContext;

trait InventoryLineItems
{
    /**
     * Genera entre 1 y 5 líneas de producto con cantidades y precios plausibles.
     *
     * @param array<string, mixed> $record
     * @return array<string, mixed>
     */
    protected function addLineItems(array $record, SeedContext $ctx): array
    {
        $lines = [];
        $lineCount = $ctx->faker()->int(1, 5);

        for ($n = 0; $n < $lineCount; $n++) {
            $productId = $ctx->randomWsIdOf('Products');
            if ($productId === null) {
                break;
            }
            $lines[] = [
                'productid' => $productId,
                'quantity' => $ctx->faker()->int(1, 10),
                'listprice' => $ctx->faker()->float(50, 2000),
            ];
        }

        if ($lines !== []) {
            $record['LineItems'] = $lines;
        }
        return $record;
    }
}
