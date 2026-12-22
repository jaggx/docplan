<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering;

use PhpOffice\PhpWord\ComplexType\TblWidth as TblWidthComplexType;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use Jaggx\DocPlan\Instructions\Table\CellPlacement;
use Jaggx\DocPlan\Instructions\Table\CellSpec;
use Jaggx\DocPlan\Instructions\Table\RunSpec;
use Jaggx\DocPlan\Instructions\Table\TableSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;
use Jaggx\DocPlan\Instructions\Table\VerticalMerge;

/**
 * @internal
 */
final class TableFactory
{
    public function create(TableSpec $spec): Table
    {
        $table = new Table($spec->style instanceof TableStyle ? $this->tableStyle($spec->style) : $spec->style);

        foreach ($spec->layout() as $index => $placements) {
            $row = $spec->rows[$index];
            $table->addRow($row->height, ['tblHeader' => $row->header]
                + ($row->cantSplit ? ['cantSplit' => true] : [])
                + ($row->exactHeight ? ['exactHeight' => true] : []));

            foreach ($placements as $placement) {
                $cell = $table->addCell($this->width($spec, $placement), $this->cellStyle($placement));
                if ($placement->merge !== VerticalMerge::Continue) {
                    $this->fill($cell, $placement->cell);
                }
            }
        }

        return $table;
    }

    /**
     * @return array<string, int|string|bool|TblWidthComplexType>
     */
    private function tableStyle(TableStyle $style): array
    {
        $array = $style->toArray();
        if ($style->indent !== null) {
            // Style\Table::setIndent() only takes a TblWidth object.
            $array['indent'] = new TblWidthComplexType($style->indent, TblWidth::TWIP);
        }

        return $array;
    }

    private function width(TableSpec $spec, CellPlacement $placement): ?int
    {
        if ($spec->columns === []) {
            return null;
        }

        return array_sum(array_slice($spec->columns, $placement->column, $placement->cell->colspan));
    }

    /**
     * @return array<string, int|string>
     */
    private function cellStyle(CellPlacement $placement): array
    {
        $cell = $placement->cell;
        $style = [];
        if ($cell->colspan > 1) {
            $style['gridSpan'] = $cell->colspan;
        }
        if ($placement->merge !== VerticalMerge::None) {
            $style['vMerge'] = $placement->merge === VerticalMerge::Restart ? 'restart' : 'continue';
        }
        if ($placement->merge !== VerticalMerge::Continue) {
            if ($cell->bgColor !== null) {
                $style['bgColor'] = $cell->bgColor;
            }
            if ($cell->valign !== null) {
                $style['valign'] = $cell->valign;
            }
        }

        return $style;
    }

    private function fill(Cell $cell, CellSpec $spec): void
    {
        // numStyle '' avoids a PHP 8.5 "null as array offset" deprecation inside PHPWord's paragraph writer.
        $paragraph = ['numStyle' => ''] + ($spec->alignment === null ? [] : ['alignment' => $spec->alignment]);
        $textRun = $cell->addTextRun($paragraph);

        $runs = is_string($spec->content) ? [new RunSpec($spec->content)] : $spec->content;
        foreach ($runs as $run) {
            $textRun->addText($run->text, $this->font($run));
        }
    }

    /**
     * @return array<string, bool|int|float|string>
     */
    private function font(RunSpec $run): array
    {
        return array_filter([
            'bold' => $run->bold,
            'italic' => $run->italic,
            'underline' => $run->underline === true ? 'single' : null,
            'size' => $run->size,
            'color' => $run->color,
            'name' => $run->font,
        ], static fn(bool|int|float|string|null $v): bool => $v !== null);
    }
}
