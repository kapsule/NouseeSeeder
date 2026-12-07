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
 * Seeder de Contactos (depende de Accounts).
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders;

final class ContactsSeeder extends AbstractSeeder
{
    /**
     * module
     * @return string
     */
    public function module(): string
    {
        return 'Contacts';
    }

    /**
     * fieldsToFill
     * @return array<int, string>
     */
    protected function fieldsToFill(): array
    {
        return [
            'firstname',
            'lastname',
            'assigned_user_id',
            'account_id',
            'email',
            'phone',
            'mobile',
            'title',
            'department',
            'leadsource',
            'mailingstreet',
            'mailingcity',
            'mailingstate',
            'mailingpostalcode',
            'mailingcountry',
            'description',
        ];
    }
}
