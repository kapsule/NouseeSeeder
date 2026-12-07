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
 * Generador de valores por campo guiado por vtws_describe().
 *
 * La descripción webservice es la fuente de verdad de lo que vtws_create
 * acepta: tipos, obligatoriedad, editable, valores de picklist y módulos de
 * referencia. Así el seeder cubre automáticamente los campos obligatorios
 * —incluidos los custom— sin hardcodear nada del schema.
 */

declare(strict_types=1);

namespace Nousee\Database\Seeders\Core;

use Nousee\Database\Factories\FakeDataFactory;
use Nousee\Database\Seeders\Core\SeedContext;

final class FieldValueGenerator
{
    private SeedContext $ctx;

    private FakeDataFactory $faker;

    /** @var array<string, array<string, array>> describe por módulo y nombre de campo. */
    private array $describeCache = [];

    /** Campos que nunca sembramos aunque el describe los ofrezca. */
    private const NEVER_SEED = ['id', 'modifiedby', 'tags', 'starred', 'LineItems'];

    public function __construct(SeedContext $ctx)
    {
        $this->ctx = $ctx;
        $this->faker = $ctx->faker();
    }

    /**
     * Campos editables de un módulo según el webservice, indexados por nombre.
     *
     * @return array<string, array>
     */
    public function moduleFields(string $module): array
    {
        if (isset($this->describeCache[$module])) {
            return $this->describeCache[$module];
        }

        $describe = \vtws_describe($module, $this->ctx->user());
        $fields = [];

        foreach ($describe['fields'] as $field) {
            $name = (string) $field['name'];
            if (!$field['editable'] || in_array($name, self::NEVER_SEED, true)) {
                continue;
            }
            $fields[$name] = $field;
        }

        $this->describeCache[$module] = $fields;
        return $fields;
    }

    /**
     * Construye un registro: obligatorios (auto) + campos solicitados.
     * $overrides permite al seeder concreto fijar/completar valores al final.
     *
     * @param array<string> $fieldsToFill
     * @param callable|null $overrides fn(array $record): array
     * @return array<string, mixed>
     */
    public function buildRecord(string $module, array $fieldsToFill = [], ?callable $overrides = null): array
    {
        $fields = $this->moduleFields($module);

        $mandatory = array_keys(array_filter(
            $fields,
            static fn (array $f): bool => (bool) $f['mandatory']
        ));

        $targets = array_unique(array_merge($mandatory, $fieldsToFill));
        $record = [];

        foreach ($targets as $fieldName) {
            $field = $fields[$fieldName] ?? null;
            if ($field === null) {
                // El seeder pidió un campo que el webservice no expone: ignorar.
                continue;
            }
            $value = $this->valueFor($module, $field);
            if ($value !== null) {
                $record[$fieldName] = $value;
            }
        }

        if ($overrides !== null) {
            $record = $overrides($record);
        }

        return $record;
    }

    /**
     * Resuelve el valor de un campo según su tipo webservice.
     *
     * @param array{name: string, type: array<string, mixed>} $field
     * @return mixed null = no añadir el campo
     */
    private function valueFor(string $module, array $field): mixed
    {
        $type = (string) ($field['type']['name'] ?? 'string');
        $name = (string) $field['name'];

        return match ($type) {
            'owner', 'multiowner' => $this->ctx->randomUserWsId(),
            'reference' => $this->referenceValue($module, $field),
            'picklist' => $this->picklistValue($field),
            'multipicklist' => $this->multipicklistValue($field),
            'date' => $this->dateValue($name),
            'datetime' => $this->dateValue($name) . ' ' . $this->timeValue(),
            'time' => $this->timeValue(),
            'currency' => $this->currencyValue($name),
            'integer' => $this->faker->int(1, 500),
            'double' => $this->faker->float(0, 100),
            'boolean' => $this->faker->chance(0.7) ? '1' : '0',
            'phone' => $this->phoneValue($name),
            'email' => $this->faker->email(),
            'url' => $this->faker->website(),
            'text' => $this->textValue($name),
            'skype' => 'nousee.demo.' . $this->faker->int(100, 999),
            'file' => $this->faker->documentTitle() . '.pdf',
            default => $this->stringValue($module, $name),
        };
    }

    /**
     * Referencias: elige el primer módulo destino con registros ya sembrados.
     *
     * @param array{name: string, type: array<string, mixed>} $field
     */
    private function referenceValue(string $module, array $field): ?string
    {
        $referenceModules = (array) ($field['type']['refersTo'] ?? []);
        if ($referenceModules === []) {
            return null;
        }

        foreach ($referenceModules as $refModule) {
            if ($refModule === 'Users') {
                return $this->ctx->randomUserWsId();
            }
            if ($refModule === 'Currency') {
                return $this->ctx->baseCurrencyWsId();
            }
            $wsId = $this->ctx->randomWsIdOf((string) $refModule);
            if ($wsId !== null) {
                return $wsId;
            }
        }

        if ($field['mandatory']) {
            throw new \RuntimeException(sprintf(
                "El campo obligatorio '%s' de %s requiere registros previos de: %s. "
                . "Revisa el orden del pipeline.",
                $field['name'],
                $module,
                implode('/', $referenceModules)
            ));
        }
        return null;
    }

    /**
     * Picklist: valores reales del describe (filtrados por rol del usuario).
     *
     * @param array{name: string, type: array<string, mixed>} $field
     */
    private function picklistValue(array $field): ?string
    {
        $values = $this->picklistRawValues($field);
        if ($values === []) {
            return null;
        }
        return $this->faker->pick($values);
    }

    /**
     * @param array{name: string, type: array<string, mixed>} $field
     */
    private function multipicklistValue(array $field): ?string
    {
        $values = $this->picklistRawValues($field);
        if ($values === []) {
            return null;
        }
        $chosen = (array) array_rand(array_flip($values), $this->faker->int(1, min(2, count($values))));
        return implode(' | ', $chosen);
    }

    /**
     * @param array{name: string, type: array<string, mixed>} $field
     * @return array<string>
     */
    private function picklistRawValues(array $field): array
    {
        $raw = (array) ($field['type']['picklistValues'] ?? []);
        $values = [];
        foreach ($raw as $entry) {
            $value = (string) ($entry['value'] ?? '');
            if ($value !== '' && $value !== '--None--') {
                $values[] = $value;
            }
        }
        if ($values === [] && isset($field['type']['defaultValue'])) {
            $values = [(string) $field['type']['defaultValue']];
        }
        return $values;
    }

    /**
     * Fechas coherentes con el dominio: cierres/promesas miran al futuro,
     * el resto se reparte en los últimos ~6 meses.
     */
    private function dateValue(string $fieldName): string
    {
        foreach (['closingdate', 'enddate', 'duedate', 'validtill', 'expiry', 'warranty'] as $hint) {
            if (str_contains($fieldName, $hint)) {
                return $this->faker->futureDate(90);
            }
        }
        return $this->faker->pastDate(180);
    }

    /**
     * timeValue
     * @return string
     */
    private function timeValue(): string
    {
        return sprintf('%02d:%02d:00', $this->faker->int(8, 18), $this->faker->pick([0, 15, 30, 45]));
    }

    /**
     * phoneValue
     * @param string $fieldName
     * @return string
     */
    private function phoneValue(string $fieldName): string
    {
        return str_contains($fieldName, 'mobile') ? $this->faker->mobile() : $this->faker->phone();
    }

    /**
     * Importes plausibles según el campo: cifras de negocio grandes para
     * ingresos/importes, precios modestos para unidades de venta.
     */
    private function currencyValue(string $fieldName): float
    {
        if (str_contains($fieldName, 'revenue')) {
            return $this->faker->float(500000, 25000000, 0);
        }
        if (str_contains($fieldName, 'amount') || str_contains($fieldName, 'total')) {
            return $this->faker->float(1500, 95000, 0);
        }
        return $this->faker->float(10, 5000);
    }

    /**
     * Textos largos coherentes: direcciones para calles, párrafo para lo demás.
     */
    private function textValue(string $fieldName): string
    {
        if (str_contains($fieldName, 'street') || str_contains($fieldName, 'address')) {
            return $this->faker->streetAddress();
        }
        return $this->faker->description();
    }

    /**
     * Strings realistas según el nombre del campo (heurística en español).
     */
    private function stringValue(string $module, string $fieldName): string
    {
        return match (true) {
            in_array($fieldName, ['accountname', 'company', 'vendorname'], true) => $this->faker->companyName(),
            in_array($fieldName, ['productname', 'assetname'], true) => $this->faker->productName(),
            $fieldName === 'servicename' => $this->faker->serviceName(),
            $fieldName === 'potentialname' => $this->faker->potentialName(),
            $fieldName === 'ticket_title' => $this->faker->ticketTitle(),
            $fieldName === 'projectname' => $this->faker->projectName(),
            $fieldName === 'notes_title' => $this->faker->documentTitle(),
            $fieldName === 'bookname' => 'Tarifa demo ' . $this->faker->int(1, 99),
            $fieldName === 'contract_name' => 'Contrato demo ' . $this->faker->int(1000, 9999),
            in_array($fieldName, ['milestonename', 'projectmilestonename'], true) => 'Hito ' . $this->faker->int(1, 12),
            $fieldName === 'projecttaskname' => 'Tarea ' . $this->faker->int(1, 99),
            $fieldName === 'firstname' => $this->faker->firstName(),
            $fieldName === 'lastname' => $this->faker->lastName(),
            $fieldName === 'commentcontent' => $this->faker->ticketDescription(),
            $fieldName === 'title' => $this->faker->jobTitle(),
            $fieldName === 'department' => $this->faker->department(),
            str_contains($fieldName, 'email') => $this->faker->email(),
            str_contains($fieldName, 'phone') || str_contains($fieldName, 'fax') => $this->phoneValue($fieldName),
            str_contains($fieldName, 'city') => $this->faker->city(),
            str_contains($fieldName, 'state') || str_contains($fieldName, 'province') => $this->faker->state(),
            str_contains($fieldName, 'country') => $this->faker->country(),
            str_contains($fieldName, 'zip') || str_contains($fieldName, 'code') || str_contains($fieldName, 'postal') => $this->faker->postalCode(),
            str_contains($fieldName, 'street') || str_contains($fieldName, 'address') => $this->faker->streetAddress(),
            str_contains($fieldName, 'serial') => 'SN-' . $this->faker->int(100000, 999999),
            str_contains($fieldName, 'website') || str_contains($fieldName, 'url') => $this->faker->website(),
            $fieldName === 'subject' => 'Documento demo ' . $this->faker->int(1000, 9999),
            default => sprintf('%s demo %04d', ucfirst($module), $this->faker->int(1, 9999)),
        };
    }
}
