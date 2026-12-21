<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Operation;

use Jaggx\DocPlan\Instructions\InvalidField;

final readonly class CloneBlock implements Operation
{
    public function __construct(
        public string $name,
        public int $count,
    ) {
        Guard::name($name);
        if ($count < 0) {
            throw InvalidField::of('count', 'must be >= 0');
        }
    }

    public function toArray(): array
    {
        return ['op' => 'cloneBlock', 'name' => $this->name, 'count' => $this->count];
    }
}
