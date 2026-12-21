<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions;

use InvalidArgumentException;

/**
 * A value object rejected one of its own fields. The reason never repeats the field name.
 */
final class InvalidField extends InvalidArgumentException
{
    private function __construct(
        public readonly string $field,
        public readonly string $reason,
    ) {
        parent::__construct("{$field}: {$reason}");
    }

    public static function of(string $field, string $reason): self
    {
        return new self($field, $reason);
    }
}
