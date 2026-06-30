<?php

namespace App\Imports\Xdr;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use JsonException;

final class XdrValueCaster
{
    public static function nullIfBlank(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    public static function boolean(?string $value): ?bool
    {
        $value = self::nullIfBlank($value);

        if ($value === null) {
            return null;
        }

        return match (strtolower($value)) {
            'true', 't', 'y', 'yes', '1' => true,
            'false', 'f', 'n', 'no', '0' => false,
            default => throw new InvalidArgumentException("Invalid boolean value [{$value}]."),
        };
    }

    public static function integer(?string $value): ?int
    {
        $value = self::nullIfBlank($value);

        if ($value === null) {
            return null;
        }

        if (! preg_match('/^-?\d+$/', $value)) {
            throw new InvalidArgumentException("Invalid integer value [{$value}].");
        }

        return (int) $value;
    }

    public static function timestamp(?string $value): ?string
    {
        $value = self::nullIfBlank($value);

        if ($value === null) {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->toDateTimeString();
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException("Invalid timestamp value [{$value}].", previous: $exception);
        }
    }

    public static function json(?string $value): ?array
    {
        $value = self::nullIfBlank($value);

        if ($value === null) {
            return null;
        }

        try {
            return json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException("Invalid JSON value.", previous: $exception);
        }
    }
}
