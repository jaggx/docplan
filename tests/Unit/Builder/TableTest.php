<?php

declare(strict_types=1);

use Jaggx\DocPlan\Builder\Table;
use Jaggx\DocPlan\Instructions\InvalidField;
use Jaggx\DocPlan\Instructions\Table\CellSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;

it('builds a table spec', function (): void {
    $spec = Table::make()
        ->style('Grid Table 4')
        ->columns(100, 100)
        ->header(['A', 'B'])
        ->row(['1', new CellSpec('2', alignment: 'end')])
        ->build();

    expect($spec->toArray())->toBe([
        'style' => 'Grid Table 4',
        'columns' => [100, 100],
        'rows' => [
            ['cells' => ['A', 'B'], 'tblHeader' => true],
            ['cells' => ['1', ['content' => '2', 'alignment' => 'end']]],
        ],
    ]);
});

it('accepts a row height and a TableStyle', function (): void {
    $spec = Table::make()->style(new TableStyle(borderSize: 4))->row(['x'], 300)->build();

    expect($spec->rows[0]->height)->toBe(300)
        ->and($spec->style)->toBeInstanceOf(TableStyle::class);
});

it('passes cantSplit and exactHeight to rows and headers', function (): void {
    $spec = Table::make()
        ->header(['h'], 300, cantSplit: true, exactHeight: true)
        ->row(['x'], 300, cantSplit: true, exactHeight: true)
        ->build();

    foreach ($spec->rows as $row) {
        expect($row->cantSplit)->toBeTrue()->and($row->exactHeight)->toBeTrue();
    }
    expect($spec->rows[0]->tblHeader)->toBeTrue();
});

it('rejects ragged rows on build', function (): void {
    Table::make()->columns(100, 100)->row(['1', '2'])->row(['3'])->build();
})->throws(InvalidField::class);

it('rejects a table without rows', function (): void {
    Table::make()->build();
})->throws(InvalidArgumentException::class);
