<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

use Jaggx\DocPlan\Instructions\InvalidField;

final readonly class RowSpec
{
    /** @var list<CellSpec> */
    public array $cells;

    /**
     * @param  array<mixed>  $cells  non-empty list of CellSpec
     */
    public function __construct(
        array $cells,
        public ?int $height = null,
        public bool $tblHeader = false,
        public bool $cantSplit = false,
        public bool $exactHeight = false,
    ) {
        $list = [];
        foreach ($cells as $cell) {
            if (! $cell instanceof CellSpec) {
                throw InvalidField::of('cells', 'must contain only cells');
            }
            $list[] = $cell;
        }
        if ($list === [] || ! array_is_list($cells)) {
            throw InvalidField::of('cells', 'must be a non-empty list of cells');
        }
        $this->cells = $list;

        Check::nonNegative('height', $height);
        if ($exactHeight && $height === null) {
            throw InvalidField::of('exactHeight', 'requires height');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['cells' => array_map(static fn(CellSpec $c): string|array => $c->toArray(), $this->cells)]
            + ($this->height === null ? [] : ['height' => $this->height])
            + ($this->tblHeader ? ['tblHeader' => true] : [])
            + ($this->cantSplit ? ['cantSplit' => true] : [])
            + ($this->exactHeight ? ['exactHeight' => true] : []);
    }
}
