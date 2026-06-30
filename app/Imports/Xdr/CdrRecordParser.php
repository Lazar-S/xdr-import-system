<?php

namespace App\Imports\Xdr;

use InvalidArgumentException;

final class CdrRecordParser
{
    private const VALID_CDR_TICKET_TYPE_IDS = [100, 101, 102];

    public function parse(array $fields): array
    {
        if (count($fields) !== CdrFieldMap::EXPECTED_FIELD_COUNT) {
            throw new InvalidArgumentException(sprintf(
                'Expected %d fields, got %d.',
                CdrFieldMap::EXPECTED_FIELD_COUNT,
                count($fields)
            ));
        }

        $record = [];

        foreach (CdrFieldMap::columns() as $position => $column) {
            $rawValue = $fields[$position - 1] ?? null;
            $record[$column] = $this->cast($column, $rawValue);
        }

        $this->validateRecordIdentity($record);

        return $record;
    }

    private function cast(string $column, ?string $value): mixed
    {
        if (in_array($column, CdrFieldMap::booleanColumns(), true)) {
            return XdrValueCaster::boolean($value);
        }

        if (
            in_array($column, CdrFieldMap::integerColumns(), true) ||
            in_array($column, CdrFieldMap::bigIntegerColumns(), true)
        ) {
            return XdrValueCaster::integer($value);
        }

        if (in_array($column, CdrFieldMap::timestampColumns(), true)) {
            return XdrValueCaster::timestamp($value);
        }

        if (in_array($column, CdrFieldMap::jsonColumns(), true)) {
            return XdrValueCaster::json($value);
        }

        return XdrValueCaster::nullIfBlank($value);
    }

    private function validateRecordIdentity(array $record): void
    {
        if (!in_array((int) $record['ticket_type_id'], self::VALID_CDR_TICKET_TYPE_IDS, true)) {
            throw new InvalidArgumentException(sprintf(
                'Record is not a CRCE CDR ticket. Expected ticket_type_id one of [%s].',
                implode(', ', self::VALID_CDR_TICKET_TYPE_IDS)
            ));
        }

        if ($record['application'] !== 'CRCE') {
            throw new InvalidArgumentException('Record is not a CRCE ticket. Expected application CRCE.');
        }

        if ($record['ticket_type'] !== 'CDR') {
            throw new InvalidArgumentException('Record is not a CDR ticket. Expected ticket_type CDR.');
        }
    }
}
