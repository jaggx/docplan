<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Builder;

use Jaggx\DocPlan\Instructions\Table\CellSpec;
use Jaggx\DocPlan\Instructions\Table\RowSpec;
use Jaggx\DocPlan\Instructions\Table\TableSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;

final class Table
{
    private string|TableStyle|null $style = null;

    /** @var list<int> */
    private array $columns = [];

    /** @var list<RowSpec> */
    private array $rows = [];

    public static function make(): self
    {
        return new self();
    }

    public function style(string|TableStyle $style): self
    {
        $this->style = $style;

        return $this;
    }

    public function columns(int ...$widths): self
    {
        $this->columns = array_values($widths);

        return $this;
    }

    /**
     * @param  list<string|CellSpec>  $cells
     */
    public function header(array $cells, ?int $height = null, bool $cantSplit = false, bool $exactHeight = false): self
    {
        $this->rows[] = new RowSpec(self::cells($cells), $height, tblHeader: true, cantSplit: $cantSplit, exactHeight: $exactHeight);

        return $this;
    }

    /**
     * @param  list<string|CellSpec>  $cells
     */
    public function row(array $cells, ?int $height = null, bool $cantSplit = false, bool $exactHeight = false): self
    {
        $this->rows[] = new RowSpec(self::cells($cells), $height, false, $cantSplit, $exactHeight);

        return $this;
    }

    public function build(): TableSpec
    {
        return new TableSpec($this->style, $this->columns, $this->rows);
    }

    /**
     * @param  list<string|CellSpec>  $cells
     * @return list<CellSpec>
     */
    private static function cells(array $cells): array
    {
        return array_map(
            static fn(string|CellSpec $cell): CellSpec => $cell instanceof CellSpec ? $cell : new CellSpec($cell),
            $cells,
        );
    }
}
