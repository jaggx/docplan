<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Exception;

use InvalidArgumentException;

final class InvalidInstructions extends InvalidArgumentException
{
    private function __construct(
        public readonly string $path,
        string $reason,
    ) {
        parent::__construct("Invalid instructions at {$path}: {$reason}");
    }

    public static function at(string $path, string $reason): self
    {
        return new self($path, $reason);
    }
}
