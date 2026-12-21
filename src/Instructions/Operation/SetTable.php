<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Operation;

use Jaggx\DocPlan\Instructions\Table\TableSpec;

final readonly class SetTable implements Operation
{
    public function __construct(
        public string $name,
        public TableSpec $table,
    ) {
        Guard::name($name);
    }

    public function toArray(): array
    {
        return ['op' => 'setTable', 'name' => $this->name, 'table' => $this->table->toArray()];
    }
}
