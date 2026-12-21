<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Operation;

final readonly class DeleteBlock implements Operation
{
    public function __construct(public string $name)
    {
        Guard::name($name);
    }

    public function toArray(): array
    {
        return ['op' => 'deleteBlock', 'name' => $this->name];
    }
}
