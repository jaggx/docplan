<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

/**
 * @internal
 */
final readonly class CellPlacement
{
    public function __construct(
        public CellSpec $cell,
        public VerticalMerge $merge,
        public int $column,
    ) {}
}
