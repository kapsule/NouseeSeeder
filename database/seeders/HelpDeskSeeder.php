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
 * Seeder de Tickets de soporte (fase 6). Depende de Accounts/Contacts/Products.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class HelpDeskSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'HelpDesk';
    }

    /**
     * fieldsToFill
     * @return array<int, string>
     */
    protected function fieldsToFill(): array
    {
        return [
            'ticket_title',
            'assigned_user_id',
            'parent_id',
            'contact_id',
            'product_id',
            'ticketpriorities',
            'ticketseverities',
            'ticketstatus',
            'ticketcategories',
            'description',
        ];
    }
}
