<?php

namespace App\Imports\Xdr;

use InvalidArgumentException;

final class ConfRecordParser
{
    private const VALID_CONF_TICKET_TYPE_IDS = [130];

    public function parse(array $fields): array
    {
        if (count($fields) !== ConfFieldMap::EXPECTED_FIELD_COUNT) {
            throw new InvalidArgumentException(sprintf(
                'Expected %d fields, got %d.',
                ConfFieldMap::EXPECTED_FIELD_COUNT,
                count($fields)
            ));
        }

        $record = [];

        foreach (ConfFieldMap::columns() as $position => $column) {
            $rawValue = $fields[$position - 1] ?? null;
            $record[$column] = $this->cast($column, $rawValue);
        }

        $this->validateRecordIdentity($record);

        return $record;
    }

    private function cast(string $column, ?string $value): mixed
    {
        if (in_array($column, ConfFieldMap::booleanColumns(), true)) {
            return XdrValueCaster::boolean($value);
        }

        if (
            in_array($column, ConfFieldMap::integerColumns(), true) ||
            in_array($column, ConfFieldMap::bigIntegerColumns(), true)
        ) {
            return XdrValueCaster::integer($value);
        }

        if (in_array($column, ConfFieldMap::timestampColumns(), true)) {
            return XdrValueCaster::timestamp($value);
        }

        return XdrValueCaster::nullIfBlank($value);
    }

    private function validateRecordIdentity(array $record): void
    {
        if (! in_array((int) $record['ticket_type_id'], self::VALID_CONF_TICKET_TYPE_IDS, true)) {
            throw new InvalidArgumentException(sprintf(
                'Record is not a CRCE CONF ticket. Expected ticket_type_id one of [%s].',
                implode(', ', self::VALID_CONF_TICKET_TYPE_IDS)
            ));
        }

        if ($record['application'] !== 'CRCE') {
            throw new InvalidArgumentException('Record is not a CRCE ticket. Expected application CRCE.');
        }

        if ($record['ticket_type'] !== 'CONF') {
            throw new InvalidArgumentException('Record is not a CONF ticket. Expected ticket_type CONF.');
        }
    }
}
