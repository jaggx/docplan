<?php

declare(strict_types=1);

use Jaggx\DocPlan\Instructions\Image\ImageData;
use Jaggx\DocPlan\Instructions\InvalidField;
use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Operation\CloneBlock;
use Jaggx\DocPlan\Instructions\Operation\DeleteBlock;
use Jaggx\DocPlan\Instructions\Operation\SetImage;
use Jaggx\DocPlan\Instructions\Operation\SetValue;
use Jaggx\DocPlan\Instructions\Options;

it('serializes every op as in the spec', function () {
    $uri = ImageData::fromBytes("\x89PNG\r\n\x1a\n" . 'example-pixels')->toDataUri();

    expect(exampleInstructions()->toArray())->toBe([
        'version' => Instructions::VERSION,
        'options' => ['macroOpening' => '${', 'macroClosing' => '}', 'escape' => true],
        'operations' => [
            ['op' => 'setValue', 'name' => 'customer', 'value' => "Acme & Co.\nMilan", 'limit' => 1],
            ['op' => 'setImage', 'name' => 'logo', 'src' => $uri, 'width' => 120, 'height' => '3cm', 'ratio' => true],
            ['op' => 'cloneBlock', 'name' => 'items', 'count' => 3],
            ['op' => 'deleteBlock', 'name' => 'disclaimer'],
            ['op' => 'setTable', 'name' => 'summary', 'table' => [
                'style' => 'Grid Table 4',
                'columns' => [3000, 2000, 2000],
                'rows' => [
                    ['cells' => ['Item', 'Qty', 'Price'], 'height' => 400, 'tblHeader' => true],
                    ['cells' => [
                        'Widget',
                        ['content' => '2', 'alignment' => 'end'],
                        ['content' => [['text' => '€ 10', 'bold' => true, 'color' => 'C00000']], 'bgColor' => 'F2F2F2'],
                    ]],
                ],
            ]],
            ['op' => 'setTable', 'name' => 'styled', 'table' => [
                'style' => [
                    'borderSize' => 4, 'borderColor' => '000000', 'cellMargin' => 80, 'borderTopSize' => 12,
                    'borderInsideHColor' => 'CCCCCC', 'cellMarginLeft' => 120, 'cellSpacing' => 20, 'indent' => 240,
                    'bidiVisual' => true,
                ],
                'columns' => [2000, 2000],
                'rows' => [
                    ['cells' => [
                        [
                            'content' => 'Total', 'borderBottomSize' => 12, 'borderBottomStyle' => 'double',
                            'paddingTop' => 50, 'textDirection' => 'btLr', 'noWrap' => false,
                        ],
                        ['content' => '€ 10', 'alignment' => 'end'],
                    ], 'height' => 400, 'cantSplit' => true, 'exactHeight' => true],
                ],
            ]],
        ],
    ]);
});

it('omits empty options and null fields', function () {
    $i = new Instructions(new Options(), [new SetValue('a', null), new SetImage('b', ImageData::fromBytes("\x89PNG\r\n\x1a\nx"))]);

    $array = $i->toArray();

    expect($array)->not->toHaveKey('options')
        ->and($array['operations'][0])->toBe(['op' => 'setValue', 'name' => 'a', 'value' => null])
        ->and(array_keys($array['operations'][1]))->toBe(['op', 'name', 'src']);
});

it('encodes json with unicode and zero fractions intact', function () {
    $json = new Instructions(new Options(), [new SetValue('n', 'Città'), new SetValue('f', 1.0), new SetValue('u', 'a/b')])->toJson();

    expect($json)->toContain('"Città"')->toContain('1.0')->toContain('"a/b"');
});

it('accepts extra json flags', function () {
    expect(new Instructions(new Options(), [])->toJson(JSON_PRETTY_PRINT))->toContain("\n");
});

it('rejects invalid operation fields', function (Closure $make, string $field, string $reason) {
    try {
        $make();
        $this->fail('expected InvalidField');
    } catch (InvalidField $e) {
        expect($e->field)->toBe($field)->and($e->reason)->toBe($reason);
    }
})->with([
    'empty name' => [fn() => new SetValue('', 1), 'name', 'must not be empty'],
    'nan' => [fn() => new SetValue('a', NAN), 'value', 'must be finite'],
    'inf' => [fn() => new SetValue('a', INF), 'value', 'must be finite'],
    'dimension newline' => [fn() => new SetImage('a', ImageData::fromBytes("\x89PNG\r\n\x1a\nx"), "3cm\n"), 'width', 'must be a number, a number with a unit (cm, mm, in, pt, pc, px, %, em, ex) or auto'],
    'limit 0' => [fn() => new SetValue('a', 1, 0), 'limit', 'must be >= 1'],
    'delete empty name' => [fn() => new DeleteBlock(''), 'name', 'must not be empty'],
    'negative count' => [fn() => new CloneBlock('a', -1), 'count', 'must be >= 0'],
    'width 0' => [fn() => new SetImage('a', ImageData::fromBytes("\x89PNG\r\n\x1a\nx"), 0), 'width', 'must be >= 1'],
    'bad height' => [fn() => new SetImage('a', ImageData::fromBytes("\x89PNG\r\n\x1a\nx"), null, '3 furlongs'), 'height', 'must be a number, a number with a unit (cm, mm, in, pt, pc, px, %, em, ex) or auto'],
    'empty opening' => [fn() => new Options(''), 'macroOpening', 'must not be empty'],
    'empty closing' => [fn() => new Options(null, ''), 'macroClosing', 'must not be empty'],
]);

it('accepts valid dimensions and a zero count', function () {
    $png = ImageData::fromBytes("\x89PNG\r\n\x1a\nx");

    foreach (['auto', 'AUTO', '12', '1.5cm', '50%', '10px'] as $dim) {
        expect(new SetImage('a', $png, $dim)->width)->toBe($dim);
    }
    expect(new CloneBlock('a', 0)->count)->toBe(0);
});

it('rejects non-operations in Instructions', function () {
    new Instructions(new Options(), ['nope']);
})->throws(InvalidField::class, 'operations: must contain only operations');
