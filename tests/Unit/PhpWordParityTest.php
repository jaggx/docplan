<?php

declare(strict_types=1);

use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Operation\SetTable;
use Jaggx\DocPlan\Instructions\Parser;
use Jaggx\DocPlan\Instructions\Table\Check;
use Jaggx\DocPlan\Instructions\Table\RunSpec;
use Jaggx\DocPlan\Instructions\Table\TableSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;
use PhpOffice\PhpWord\SimpleType\Border;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use PhpOffice\PhpWord\SimpleType\VerticalJc;
use PhpOffice\PhpWord\Style;

/**
 * @param  class-string  $class
 * @return list<string>
 */
function prefixedConstants(string $class, string $prefix): array
{
    $values = [];
    foreach (new ReflectionClass($class)->getConstants() as $name => $value) {
        if (str_starts_with($name, $prefix) && is_string($value)) {
            $values[] = $value;
        }
    }

    return $values;
}

/**
 * @param  array<string, mixed>  $table
 */
function parsedTable(array $table): TableSpec
{
    $instructions = new Parser()->parse([
        'version' => Instructions::VERSION,
        'operations' => [['op' => 'setTable', 'name' => 't', 'table' => $table]],
    ]);
    $operation = $instructions->operations[0];
    assert($operation instanceof SetTable);

    return $operation->table;
}

/**
 * Mirrors AbstractStyle::setStyleValue(), which calls "set{$key}" when it exists (method names are case-insensitive).
 *
 * @param  class-string  $styleClass
 */
function acceptedBy(string $styleClass, string $key): bool
{
    return method_exists($styleClass, 'set' . $key);
}

/**
 * A table using every row, cell and run key, with the 2.0 names.
 */
function fullTable(): TableSpec
{
    return parsedTable([
        'rows' => [
            [
                'height' => 400,
                'tblHeader' => true,
                'cantSplit' => true,
                'exactHeight' => true,
                'cells' => [
                    [
                        'content' => [[
                            'text' => 'a',
                            'bold' => true,
                            'italic' => true,
                            'underline' => 'single',
                            'size' => 11,
                            'color' => 'FF0000',
                            'name' => 'Arial',
                        ]],
                        'alignment' => 'center',
                        'bgColor' => 'EEEEEE',
                        'valign' => 'center',
                        'gridSpan' => 2,
                        'rowspan' => 2,
                        'borderSize' => 4,
                        'borderColor' => '000000',
                        'borderStyle' => 'single',
                        'borderTopSize' => 4,
                        'borderTopColor' => '000000',
                        'borderTopStyle' => 'dashed',
                        'borderLeftSize' => 4,
                        'borderLeftColor' => '000000',
                        'borderLeftStyle' => 'dashed',
                        'borderRightSize' => 4,
                        'borderRightColor' => '000000',
                        'borderRightStyle' => 'dashed',
                        'borderBottomSize' => 4,
                        'borderBottomColor' => '000000',
                        'borderBottomStyle' => 'dashed',
                        'paddingTop' => 10,
                        'paddingLeft' => 10,
                        'paddingRight' => 10,
                        'paddingBottom' => 10,
                        'textDirection' => 'btLr',
                        'noWrap' => false,
                    ],
                    'b',
                ],
            ],
            ['cells' => ['c']],
        ],
    ]);
}

it('border styles match SimpleType\Border', function (): void {
    expect(Check::BORDER_STYLES)->toEqualCanonicalizing(Border::values());
});

it('text directions match Style\Cell::TEXT_DIR_*', function (): void {
    expect(Check::TEXT_DIRECTIONS)->toEqualCanonicalizing(prefixedConstants(Style\Cell::class, 'TEXT_DIR_'));
});

it('paragraph alignments match non-deprecated Jc', function (): void {
    expect(Check::PARAGRAPH_ALIGNMENTS)
        ->toEqualCanonicalizing(array_values(array_diff(Jc::values(), ['left', 'right', 'justify'])));
})->skip('until Task 2');

it('vertical alignments match VerticalJc', function (): void {
    expect(Check::VERTICAL_ALIGNMENTS)->toEqualCanonicalizing(VerticalJc::values());
})->skip('until Task 2');

it('table alignments match JcTable', function (): void {
    expect(Check::TABLE_ALIGNMENTS)->toEqualCanonicalizing(JcTable::values());
})->skip('until Task 2');

it('table width units match TblWidth', function (): void {
    expect(Check::TABLE_WIDTH_UNITS)->toEqualCanonicalizing(TblWidth::values());
})->skip('until Task 2');

it('table layouts match Style\Table::LAYOUT_*', function (): void {
    expect(Check::TABLE_LAYOUTS)->toEqualCanonicalizing(prefixedConstants(Style\Table::class, 'LAYOUT_'));
})->skip('until Task 2');

it('underlines match Style\Font::UNDERLINE_*', function (): void {
    expect(Check::UNDERLINES)->toEqualCanonicalizing(prefixedConstants(Style\Font::class, 'UNDERLINE_'));
})->skip('until Task 4');

it('table style keys are Style\Table setters', function (): void {
    $spec = parsedTable([
        'style' => [
            'borderSize' => 4,
            'borderColor' => '000000',
            'width' => 5000,
            'unit' => 'pct',
            'alignment' => 'center',
            'cellMargin' => 80,
            'layout' => 'fixed',
            'borderTopSize' => 4,
            'borderTopColor' => '000000',
            'borderLeftSize' => 4,
            'borderLeftColor' => '000000',
            'borderRightSize' => 4,
            'borderRightColor' => '000000',
            'borderBottomSize' => 4,
            'borderBottomColor' => '000000',
            'borderInsideHSize' => 4,
            'borderInsideHColor' => '000000',
            'borderInsideVSize' => 4,
            'borderInsideVColor' => '000000',
            'cellMarginTop' => 10,
            'cellMarginLeft' => 10,
            'cellMarginRight' => 10,
            'cellMarginBottom' => 10,
            'cellSpacing' => 10,
            'indent' => 10,
            'bidiVisual' => true,
        ],
        'rows' => [['cells' => ['a']]],
    ]);
    assert($spec->style instanceof TableStyle);

    $keys = array_keys($spec->style->toArray());
    expect($keys)->toHaveCount(26);
    $unknown = array_values(array_filter($keys, fn(string $key): bool => ! acceptedBy(Style\Table::class, $key)));

    expect($unknown)->toBe([]);
});

it('row keys are Style\Row setters', function (): void {
    $keys = array_diff(array_keys(fullTable()->rows[0]->toArray()), ['cells', 'height']);
    expect($keys)->toHaveCount(3);
    $unknown = array_values(array_filter($keys, fn(string $key): bool => ! acceptedBy(Style\Row::class, $key)));

    expect($unknown)->toBe([]);
})->skip('until Task 4');

it('cell keys are Style\Cell setters', function (): void {
    $cell = fullTable()->rows[0]->cells[0]->toArray();
    assert(is_array($cell));
    $keys = array_diff(array_keys($cell), ['content', 'rowspan']);
    expect($keys)->toHaveCount(25);
    $unknown = array_values(array_filter($keys, fn(string $key): bool => $key === 'alignment'
        ? ! acceptedBy(Style\Paragraph::class, $key)
        : ! acceptedBy(Style\Cell::class, $key)));

    expect($unknown)->toBe([]);
})->skip('until Task 4');

it('run keys are Style\Font setters', function (): void {
    $content = fullTable()->rows[0]->cells[0]->content;
    assert(is_array($content) && $content[0] instanceof RunSpec);
    $keys = array_diff(array_keys($content[0]->toArray()), ['text']);
    expect($keys)->toHaveCount(6);
    $unknown = array_values(array_filter($keys, fn(string $key): bool => ! acceptedBy(Style\Font::class, $key)));

    expect($unknown)->toBe([]);
})->skip('until Task 4');
