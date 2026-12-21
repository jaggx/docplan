<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Operation;

use Jaggx\DocPlan\Instructions\InvalidField;

final readonly class SetValue implements Operation
{
    public function __construct(
        public string $name,
        public string|int|float|bool|null $value,
        public ?int $limit = null,
    ) {
        Guard::name($name);
        if (is_float($value) && ! is_finite($value)) {
            throw InvalidField::of('value', 'must be finite');
        }
        Guard::limit($limit);
    }

    public function toArray(): array
    {
        return ['op' => 'setValue', 'name' => $this->name, 'value' => $this->value]
            + ($this->limit === null ? [] : ['limit' => $this->limit]);
    }
}
