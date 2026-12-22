<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

use Jaggx\DocPlan\Instructions\InvalidField;

/**
 * @internal
 */
final class Check
{
    /**
     * @param  list<string>  $allowed
     */
    public static function oneOf(string $field, ?string $value, array $allowed): void
    {
        if ($value !== null && ! in_array($value, $allowed, true)) {
            throw InvalidField::of($field, 'must be one of ' . implode(', ', $allowed));
        }
    }

    public static function hex(string $field, ?string $value): void
    {
        if ($value !== null && preg_match('/^[0-9A-Fa-f]{6}$/', $value) !== 1) {
            throw InvalidField::of($field, 'must be a 6-digit hex colour');
        }
    }

    public static function positive(string $field, int $value): void
    {
        if ($value < 1) {
            throw InvalidField::of($field, 'must be >= 1');
        }
    }

    public static function nonNegative(string $field, ?int $value): void
    {
        if ($value !== null && $value < 0) {
            throw InvalidField::of($field, 'must be >= 0');
        }
    }

    /**
     * Rejects a border colour or line type that would draw nothing because none of its sizes is set.
     */
    public static function needsSize(string $field, ?string $value, string $requirement, ?int ...$sizes): void
    {
        if ($value === null) {
            return;
        }
        foreach ($sizes as $size) {
            if ($size !== null) {
                return;
            }
        }

        throw InvalidField::of($field, "requires {$requirement}");
    }
}
