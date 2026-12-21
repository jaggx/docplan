<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Operation;

use Jaggx\DocPlan\Instructions\InvalidField;

/**
 * @internal
 */
final class Guard
{
    public static function name(string $name): void
    {
        if ($name === '') {
            throw InvalidField::of('name', 'must not be empty');
        }
    }

    public static function limit(?int $limit): void
    {
        if ($limit !== null && $limit < 1) {
            throw InvalidField::of('limit', 'must be >= 1');
        }
    }

    public static function dimension(string $field, int|string|null $value): void
    {
        if (is_int($value) && $value < 1) {
            throw InvalidField::of($field, 'must be >= 1');
        }
        if (is_string($value) && preg_match('/^(\d+(\.\d+)?(cm|mm|in|pt|pc|px|%|em|ex)?|auto)$/iD', $value) !== 1) {
            throw InvalidField::of($field, 'must be a number, a number with a unit (cm, mm, in, pt, pc, px, %, em, ex) or auto');
        }
    }
}
