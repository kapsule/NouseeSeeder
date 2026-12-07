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
 * Tarifarios (fase 8): vincula productos vía PriceBooks_Record_Model::
 * updateListPrice (el mismo método que usa la UI).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

use Nousee\Database\Seeders\Core\SeedContext;
use Nousee\Database\Seeders\Core\SeedStats;

final class PriceBooksSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'PriceBooks';
    }

    /**
     * fieldsToFill
     * @return array
     */
    protected function fieldsToFill(): array
    {
        return [
            'bookname',
            'assigned_user_id',
            'active',
            'description',
        ];
    }

    /**
     * customize
     * @param array $record
     * @param int $index
     * @param SeedContext $ctx
     * @return array
     */
    protected function customize(array $record, int $index, SeedContext $ctx): array
    {
        $record['bookname'] = 'Tarifa demo ' . str_pad((string) $index, 3, '0', STR_PAD_LEFT);
        return $record;
    }

    /**
     * seed
     * @param SeedContext $ctx
     * @return SeedStats
     */
    public function seed(SeedContext $ctx): SeedStats
    {
        $stats = parent::seed($ctx);

        // Enlazamos hasta 20 productos por tarifa con precio de lista plausible.
        $priceBookIds = $ctx->idsOf('PriceBooks');
        $productIds = $ctx->idsOf('Products');

        if ($priceBookIds !== [] && $productIds !== []) {
            foreach ($priceBookIds as $priceBookId) {
                try {
                    $priceBookModel = \Vtiger_Record_Model::getInstanceById($priceBookId, 'PriceBooks');
                    $productsToLink = (array) array_rand($productIds, min(20, count($productIds)));
                    foreach ($productsToLink as $productKey) {
                        $priceBookModel->updateListPrice(
                            $productIds[$productKey],
                            $ctx->faker()->float(50, 2000)
                        );
                    }
                } catch (\Throwable $e) {
                    // No interrumpe la siembra: relación opcional para la demo.
                    $this->logFailure($ctx, 'PriceBooks-Products', $priceBookId, $e->getMessage());
                }
            }
        }

        return $stats;
    }
}
