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
}
