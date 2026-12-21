<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Operation;

interface Operation
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
