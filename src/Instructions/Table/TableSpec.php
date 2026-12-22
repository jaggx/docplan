<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

use Jaggx\DocPlan\Instructions\InvalidField;

final readonly class TableSpec
{
    /** @var list<int> */
    public array $columns;

    /** @var list<RowSpec> */
    public array $rows;

    /** @var list<list<CellPlacement>> */
    private array $layout;

    /**
     * @param  array<mixed>  $columns  list of positive widths (may be empty)
     * @param  array<mixed>  $rows  non-empty list of RowSpec
     */
    public function __construct(
        public string|TableStyle|null $style,
        array $columns,
        array $rows,
    ) {
        $widths = [];
        foreach ($columns as $width) {
            if (! is_int($width) || $width < 1) {
                throw InvalidField::of('columns', 'must contain only positive integers');
            }
            $widths[] = $width;
        }
        if (! array_is_list($columns)) {
            throw InvalidField::of('columns', 'must be a list');
        }

        $list = [];
        foreach ($rows as $row) {
            if (! $row instanceof RowSpec) {
                throw InvalidField::of('rows', 'must contain only rows');
            }
            $list[] = $row;
        }
        if ($list === [] || ! array_is_list($rows)) {
            throw InvalidField::of('rows', 'must be a non-empty list of rows');
        }

        $this->columns = $widths;
        $this->rows = $list;
        $this->layout = $this->computeLayout();
    }

    /**
     * Cell placements per row, with rowspans expanded into continuation cells.
     *
     * @internal
     * @return list<list<CellPlacement>>
     */
    public function layout(): array
    {
        return $this->layout;
    }

    /**
     * @internal
     */
    public function columnCount(): int
    {
        return $this->columns === [] ? $this->width($this->layout[0]) : count($this->columns);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $style = $this->style instanceof TableStyle ? $this->style->toArray() : $this->style;

        return ($style === null || $style === [] ? [] : ['style' => $style])
            + ($this->columns === [] ? [] : ['columns' => $this->columns])
            + ['rows' => array_map(static fn(RowSpec $r): array => $r->toArray(), $this->rows)];
    }

    /**
     * @return list<list<CellPlacement>>
     */
    private function computeLayout(): array
    {
        /** @var array<int, array{CellSpec, int}> $pending column => [cell, remaining continuation rows] */
        $pending = [];
        $layout = [];
        $expected = $this->columns === [] ? null : count($this->columns);

        foreach ($this->rows as $index => $row) {
            $cells = $row->cells;
            $placements = [];
            $col = 0;

            while (true) {
                if (isset($pending[$col])) {
                    [$cell, $remaining] = $pending[$col];
                    $pending[$col] = [$cell, $remaining - 1];
                    $placements[] = new CellPlacement($cell, VerticalMerge::Continue, $col);
                } elseif ($cells !== []) {
                    $cell = array_shift($cells);
                    for ($covered = $col + 1; $covered < $col + $cell->gridSpan; $covered++) {
                        if (isset($pending[$covered])) {
                            throw InvalidField::of('rows', "row {$index} cell overlaps a rowspan");
                        }
                    }
                    if ($cell->rowspan > 1) {
                        $pending[$col] = [$cell, $cell->rowspan - 1];
                    }
                    $placements[] = new CellPlacement(
                        $cell,
                        $cell->rowspan > 1 ? VerticalMerge::Restart : VerticalMerge::None,
                        $col,
                    );
                } else {
                    break;
                }
                $col += $cell->gridSpan;
            }

            $expected ??= $col;
            if ($col !== $expected) {
                throw InvalidField::of('rows', "row {$index} spans {$col} columns, expected {$expected}");
            }

            $pending = array_filter($pending, static fn(array $p): bool => $p[1] > 0);
            $layout[] = $placements;
        }

        if ($pending !== []) {
            throw InvalidField::of('rows', 'rowspan exceeds table rows');
        }

        return $layout;
    }

    /**
     * @param  list<CellPlacement>  $placements
     */
    private function width(array $placements): int
    {
        return array_sum(array_map(static fn(CellPlacement $p): int => $p->cell->gridSpan, $placements));
    }
}
