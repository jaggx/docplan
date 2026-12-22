<?php

declare(strict_types=1);

use Jaggx\DocPlan\Instructions\InvalidField;
use Jaggx\DocPlan\Instructions\Table\CellPlacement;
use Jaggx\DocPlan\Instructions\Table\CellSpec;
use Jaggx\DocPlan\Instructions\Table\Check;
use Jaggx\DocPlan\Instructions\Table\RowSpec;
use Jaggx\DocPlan\Instructions\Table\RunSpec;
use Jaggx\DocPlan\Instructions\Table\TableSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;

/**
 * @param  list<CellSpec>  ...$cells
 */
function tableRow(CellSpec ...$cells): RowSpec
{
    return new RowSpec(array_values($cells));
}

/**
 * @param  list<list<CellPlacement>>  $layout
 * @return list<list<string>>
 */
function describeLayout(array $layout): array
{
    return array_map(
        fn(array $row): array => array_map(
            fn(CellPlacement $p): string => sprintf('%s %s col%d', $p->cell->content, $p->merge->name, $p->column),
            $row,
        ),
        $layout,
    );
}

it('lays out a plain grid', function (): void {
    $table = new TableSpec(null, [], [
        tableRow(new CellSpec('a'), new CellSpec('b'), new CellSpec('c')),
        tableRow(new CellSpec('d'), new CellSpec('e'), new CellSpec('f')),
    ]);

    $layout = $table->layout();

    expect($layout)->toHaveCount(2)
        ->and($layout[0])->toHaveCount(3)
        ->and($table->columnCount())->toBe(3)
        ->and(describeLayout($layout))->toBe([
            ['a None col0', 'b None col1', 'c None col2'],
            ['d None col0', 'e None col1', 'f None col2'],
        ]);
});

it('expands rowspan into continuation cells', function (): void {
    $table = new TableSpec(null, [], [
        tableRow(new CellSpec('A', rowspan: 2), new CellSpec('B')),
        tableRow(new CellSpec('C')),
    ]);

    expect(describeLayout($table->layout()))->toBe([
        ['A Restart col0', 'B None col1'],
        ['A Continue col0', 'C None col1'],
    ]);
});

it('handles gridSpan with rowspan', function (): void {
    $table = new TableSpec(null, [], [
        tableRow(new CellSpec('A', gridSpan: 2, rowspan: 2), new CellSpec('B')),
        tableRow(new CellSpec('C')),
    ]);

    expect(describeLayout($table->layout()))->toBe([
        ['A Restart col0', 'B None col2'],
        ['A Continue col0', 'C None col2'],
    ])->and($table->columnCount())->toBe(3);
});

it('handles a rowspan cell in the middle of a row', function (): void {
    $table = new TableSpec(null, [], [
        tableRow(new CellSpec('A'), new CellSpec('B', rowspan: 3), new CellSpec('C')),
        tableRow(new CellSpec('D'), new CellSpec('E')),
        tableRow(new CellSpec('F'), new CellSpec('G')),
    ]);

    expect(describeLayout($table->layout()))->toBe([
        ['A None col0', 'B Restart col1', 'C None col2'],
        ['D None col0', 'B Continue col1', 'E None col2'],
        ['F None col0', 'B Continue col1', 'G None col2'],
    ]);
});

it('rejects ragged rows', function (): void {
    new TableSpec(null, [], [
        tableRow(new CellSpec('A'), new CellSpec('B')),
        tableRow(new CellSpec('C')),
    ]);
})->throws(InvalidArgumentException::class, 'row 1 spans 1 columns, expected 2');

it('rejects a gridSpan cell overlapping a rowspan', function (): void {
    new TableSpec(null, [], [
        tableRow(new CellSpec('A'), new CellSpec('B', rowspan: 2)),
        tableRow(new CellSpec('C', gridSpan: 2)),
    ]);
})->throws(InvalidArgumentException::class, 'row 1 cell overlaps a rowspan');

it('rejects an overlap with a rowspan from two rows up', function (): void {
    new TableSpec(null, [], [
        tableRow(new CellSpec('A'), new CellSpec('B', rowspan: 3)),
        tableRow(new CellSpec('C')),
        tableRow(new CellSpec('E', gridSpan: 2)),
    ]);
})->throws(InvalidArgumentException::class, 'row 2 cell overlaps a rowspan');

it('rejects width mismatch with columns', function (): void {
    new TableSpec(null, [100, 100, 100], [
        tableRow(new CellSpec('A'), new CellSpec('B')),
    ]);
})->throws(InvalidArgumentException::class, 'row 0 spans 2 columns, expected 3');

it('rejects rowspan past the last row', function (): void {
    new TableSpec(null, [], [
        tableRow(new CellSpec('A', rowspan: 2)),
    ]);
})->throws(InvalidArgumentException::class, 'rowspan exceeds table rows');

it('reports grid errors against the rows field', function (): void {
    try {
        new TableSpec(null, [], [tableRow(new CellSpec('A', rowspan: 2))]);
    } catch (InvalidField $e) {
        expect($e->field)->toBe('rows')
            ->and($e->reason)->toBe('rowspan exceeds table rows')
            ->and($e->getMessage())->toBe('rows: rowspan exceeds table rows');

        return;
    }

    throw new LogicException('Expected InvalidField');
});

it('reports the field and reason of a cell error', function (): void {
    try {
        new CellSpec('x', alignment: 'middle');
    } catch (InvalidField $e) {
        expect($e->field)->toBe('alignment')
            ->and($e->reason)->toBe('must be one of start, center, end, both, mediumKashida, distribute, numTab, highKashida, lowKashida, thaiDistribute')
            ->and($e->getMessage())->toStartWith('alignment: must be one of start, center, end, both, mediumKashida');

        return;
    }

    throw new LogicException('Expected InvalidField');
});

it('validates enums and colours', function (Closure $make, string $field): void {
    try {
        $make();
    } catch (InvalidField $e) {
        expect($e->field)->toBe($field);

        return;
    }

    throw new LogicException('Expected InvalidField');
})->with([
    'cell alignment' => [fn() => new CellSpec('x', alignment: 'left'), 'alignment'],
    'cell valign' => [fn() => new CellSpec('x', valign: 'middle'), 'valign'],
    'cell bgColor' => [fn() => new CellSpec('x', bgColor: '#FFF'), 'bgColor'],
    'cell gridSpan' => [fn() => new CellSpec('x', gridSpan: 0), 'gridSpan'],
    'cell rowspan' => [fn() => new CellSpec('x', rowspan: 0), 'rowspan'],
    'cell borderStyle' => [fn() => new CellSpec('x', borderSize: 4, borderStyle: 'groove'), 'borderStyle'],
    'cell borderStyle art' => [fn() => new CellSpec('x', borderSize: 4, borderStyle: 'apples'), 'borderStyle'],
    'cell side style' => [fn() => new CellSpec('x', borderTopSize: 4, borderTopStyle: 'solid'), 'borderTopStyle'],
    'cell colour without any size' => [fn() => new CellSpec('x', borderColor: 'FF0000'), 'borderColor'],
    'cell style without any size' => [fn() => new CellSpec('x', borderStyle: 'dashed'), 'borderStyle'],
    'cell side colour without size' => [fn() => new CellSpec('x', borderLeftSize: 4, borderTopColor: 'FF0000'), 'borderTopColor'],
    'cell side size negative' => [fn() => new CellSpec('x', borderBottomSize: -1), 'borderBottomSize'],
    'cell padding negative' => [fn() => new CellSpec('x', paddingLeft: -1), 'paddingLeft'],
    'cell textDirection' => [fn() => new CellSpec('x', textDirection: 'rl'), 'textDirection'],
    'empty runs' => [fn() => new CellSpec([]), 'content'],
    'non-run content' => [fn() => new CellSpec(['text']), 'content'],
    'non-list runs' => [fn() => new CellSpec(['a' => new RunSpec('x')]), 'content'],
    'run colour' => [fn() => new RunSpec('x', color: 'red'), 'color'],
    'run size zero' => [fn() => new RunSpec('x', size: 0), 'size'],
    'run size negative' => [fn() => new RunSpec('x', size: -1.5), 'size'],
    'style unit' => [fn() => new TableStyle(unit: 'px'), 'unit'],
    'style alignment' => [fn() => new TableStyle(alignment: 'both'), 'alignment'],
    'style layout' => [fn() => new TableStyle(layout: 'grid'), 'layout'],
    'style borderColor' => [fn() => new TableStyle(borderColor: 'GG0000'), 'borderColor'],
    'style borderSize negative' => [fn() => new TableStyle(borderSize: -1), 'borderSize'],
    'style cellMargin negative' => [fn() => new TableStyle(cellMargin: -1), 'cellMargin'],
    'style side size negative' => [fn() => new TableStyle(borderInsideVSize: -1), 'borderInsideVSize'],
    'style side colour' => [fn() => new TableStyle(borderTopSize: 4, borderTopColor: 'red'), 'borderTopColor'],
    'style side colour without size' => [fn() => new TableStyle(borderTopColor: 'FF0000'), 'borderTopColor'],
    'style margin side negative' => [fn() => new TableStyle(cellMarginLeft: -5), 'cellMarginLeft'],
    'style cellSpacing negative' => [fn() => new TableStyle(cellSpacing: -1), 'cellSpacing'],
    'style indent negative' => [fn() => new TableStyle(indent: -1), 'indent'],
    'row without cells' => [fn() => new RowSpec([]), 'cells'],
    'row with non-cells' => [fn() => new RowSpec(['x']), 'cells'],
    'table without rows' => [fn() => new TableSpec(null, [], []), 'rows'],
    'table with non-rows' => [fn() => new TableSpec(null, [], ['x']), 'rows'],
    'column zero' => [fn() => new TableSpec(null, [0], [tableRow(new CellSpec('x'))]), 'columns'],
    'columns not list' => [fn() => new TableSpec(null, ['a' => 100], [tableRow(new CellSpec('x'))]), 'columns'],
]);

it('accepts legacy and shorthand-sized table colours', function (): void {
    expect(new TableStyle(borderColor: 'FF0000')->borderColor)->toBe('FF0000')
        ->and(new TableStyle(borderSize: 4, borderInsideHColor: 'FF0000')->borderInsideHColor)->toBe('FF0000')
        ->and(new TableStyle(borderSize: 0, cellMargin: 0)->toArray())->toBe(['borderSize' => 0, 'cellMargin' => 0]);
});

it('serializes table styles shorthand first', function (): void {
    expect(array_keys(new TableStyle(cellMarginTop: 10, borderTopSize: 12, borderSize: 4, cellMargin: 80, bidiVisual: false)->toArray()))
        ->toBe(['borderSize', 'cellMargin', 'borderTopSize', 'cellMarginTop', 'bidiVisual']);
});

it('mirrors PHPWord value lists', function (): void {
    $styles = PhpOffice\PhpWord\SimpleType\Border::values();
    $directions = array_values(array_filter(
        new ReflectionClass(PhpOffice\PhpWord\Style\Cell::class)->getConstants(),
        static fn(string $name): bool => str_starts_with($name, 'TEXT_DIR_'),
        ARRAY_FILTER_USE_KEY,
    ));
    $ours = Check::BORDER_STYLES;
    $dirs = Check::TEXT_DIRECTIONS;
    foreach ([&$styles, &$directions, &$ours, &$dirs] as &$list) {
        sort($list);
    }

    expect($ours)->toBe($styles)->and($dirs)->toBe($directions);
});

it('accepts shorthand cell colours with any one side size', function (): void {
    expect(new CellSpec('x', borderColor: 'FF0000', borderTopSize: 8)->borderColor)->toBe('FF0000')
        ->and(new CellSpec('x', borderSize: 4, borderTopStyle: 'double')->borderTopStyle)->toBe('double');
});

it('serializes cell styles and noWrap only when off', function (): void {
    expect(new CellSpec('x', noWrap: true)->toArray())->toBe('x')
        ->and(new CellSpec('x', borderSize: 4, borderTopSize: 8, paddingTop: 0, textDirection: 'btLr', noWrap: false)->toArray())
        ->toBe(['content' => 'x', 'borderSize' => 4, 'borderTopSize' => 8, 'paddingTop' => 0, 'textDirection' => 'btLr', 'noWrap' => false]);
});

it('accepts every valid enum value', function (): void {
    foreach (['start', 'center', 'end', 'both'] as $alignment) {
        expect(new CellSpec('x', alignment: $alignment)->alignment)->toBe($alignment);
    }
    foreach (['top', 'center', 'bottom'] as $valign) {
        expect(new CellSpec('x', valign: $valign)->valign)->toBe($valign);
    }
    expect(new RunSpec('x', color: 'c00000', size: 10.5)->color)->toBe('c00000');
});

it('rejects negative table width and row height', function (Closure $make, string $field): void {
    expect($make)->toThrow(function (InvalidField $e) use ($field): void {
        expect($e->field)->toBe($field)->and($e->reason)->toBe('must be >= 0');
    });
})->with([
    'table width' => [fn() => new TableStyle(width: -1), 'width'],
    'row height' => [fn() => new RowSpec([new CellSpec('a')], -1), 'height'],
]);

it('accepts zero table width and row height', function (): void {
    expect(new TableStyle(width: 0)->width)->toBe(0)
        ->and(new RowSpec([new CellSpec('a')], 0)->height)->toBe(0);
});

it('accepts PHPWord values', function (Closure $make): void {
    expect($make())->toBeObject();
})->with([
    'valign both' => [fn() => new CellSpec('x', valign: 'both')],
    'alignment distribute' => [fn() => new CellSpec('x', alignment: 'distribute')],
    'alignment thaiDistribute' => [fn() => new CellSpec('x', alignment: 'thaiDistribute')],
    'unit nil' => [fn() => new TableStyle(unit: 'nil')],
    'cell bgColor auto' => [fn() => new CellSpec('x', bgColor: 'auto')],
    'cell borderColor auto' => [fn() => new CellSpec('x', borderSize: 4, borderColor: 'auto')],
    'run color auto' => [fn() => new RunSpec('x', color: 'auto')],
    'table borderColor auto' => [fn() => new TableStyle(borderSize: 4, borderColor: 'auto')],
]);

it('rejects deprecated and unknown values', function (Closure $make, string $field): void {
    expect($make)->toThrow(function (InvalidField $e) use ($field): void {
        expect($e->field)->toBe($field);
    });
})->with([
    'cell alignment left' => [fn() => new CellSpec('x', alignment: 'left'), 'alignment'],
    'cell alignment right' => [fn() => new CellSpec('x', alignment: 'right'), 'alignment'],
    'cell alignment justify' => [fn() => new CellSpec('x', alignment: 'justify'), 'alignment'],
    'table alignment both' => [fn() => new TableStyle(alignment: 'both'), 'alignment'],
    'colour AUTO' => [fn() => new CellSpec('x', bgColor: 'AUTO'), 'bgColor'],
    'colour red' => [fn() => new RunSpec('x', color: 'red'), 'color'],
]);

it('serializes compactly', function (): void {
    expect(new CellSpec('x')->toArray())->toBe('x')
        ->and(new CellSpec('x', alignment: 'end')->toArray())->toBe(['content' => 'x', 'alignment' => 'end'])
        ->and(new RowSpec([new CellSpec('x')])->toArray())->toBe(['cells' => ['x']])
        ->and(new RowSpec([new CellSpec('x')], height: 400, tblHeader: true)->toArray())
        ->toBe(['cells' => ['x'], 'height' => 400, 'tblHeader' => true])
        ->and(new RowSpec([new CellSpec('x')], 300, cantSplit: true, exactHeight: true)->toArray())
        ->toBe(['cells' => ['x'], 'height' => 300, 'cantSplit' => true, 'exactHeight' => true]);
});

it('rejects exactHeight without height', function (): void {
    expect(fn() => new RowSpec([new CellSpec('x')], exactHeight: true))
        ->toThrow(InvalidField::class, 'requires height');
});

it('serializes cells with runs and spans', function (): void {
    $cell = new CellSpec(
        [new RunSpec('€ 10', bold: true, color: 'C00000'), new RunSpec('x')],
        bgColor: 'F2F2F2',
        valign: 'top',
        gridSpan: 2,
        rowspan: 3,
    );

    expect($cell->toArray())->toBe([
        'content' => [['text' => '€ 10', 'bold' => true, 'color' => 'C00000'], ['text' => 'x']],
        'bgColor' => 'F2F2F2',
        'valign' => 'top',
        'gridSpan' => 2,
        'rowspan' => 3,
    ])->and(new RunSpec('t', false, true, 'dash', 9, '000000', 'Arial')->toArray())->toBe([
        'text' => 't', 'bold' => false, 'italic' => true, 'underline' => 'dash',
        'size' => 9, 'color' => '000000', 'name' => 'Arial',
    ]);
});

it('serializes the PHPWord-named keys', function (): void {
    expect(new RunSpec('t', underline: 'dbl')->toArray())->toBe(['text' => 't', 'underline' => 'dbl'])
        ->and(new CellSpec('x', gridSpan: 2)->toArray())->toBe(['content' => 'x', 'gridSpan' => 2])
        ->and(new RowSpec([new CellSpec('x')], tblHeader: true)->toArray())->toBe(['cells' => ['x'], 'tblHeader' => true]);
});

it('rejects an unknown underline', function (): void {
    expect(fn() => new RunSpec('t', underline: 'bold'))->toThrow(InvalidField::class, 'underline: must be one of none, dash, ');
});

it('serializes a whole table', function (): void {
    $table = new TableSpec('Grid Table 4', [3000, 2000], [
        new RowSpec([new CellSpec('a'), new CellSpec('b')], tblHeader: true),
    ]);

    expect($table->toArray())->toBe([
        'style' => 'Grid Table 4',
        'columns' => [3000, 2000],
        'rows' => [['cells' => ['a', 'b'], 'tblHeader' => true]],
    ]);

    $styled = new TableSpec(
        new TableStyle(1, 'C00000', 5000, 'pct', 'center', 80, 'fixed'),
        [],
        [tableRow(new CellSpec('a'))],
    );

    expect($styled->toArray())->toBe([
        'style' => [
            'borderSize' => 1, 'borderColor' => 'C00000', 'width' => 5000, 'unit' => 'pct',
            'alignment' => 'center', 'cellMargin' => 80, 'layout' => 'fixed',
        ],
        'rows' => [['cells' => ['a']]],
    ])->and(new TableSpec(new TableStyle(), [], [tableRow(new CellSpec('a'))])->toArray())
        ->toBe(['rows' => [['cells' => ['a']]]])
        ->and(new TableSpec(null, [], [tableRow(new CellSpec('a'))])->toArray())
        ->toBe(['rows' => [['cells' => ['a']]]]);
});
