<?php

declare(strict_types=1);

use Jaggx\DocPlan\Builder\Image;
use Jaggx\DocPlan\Builder\InstructionsBuilder;
use Jaggx\DocPlan\Builder\Table;
use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Table\TableSpec;
use Jaggx\DocPlan\DocPlan;

/**
 * @return list<array<string, mixed>>
 */
function builderOps(InstructionsBuilder $builder): array
{
    /** @var list<array<string, mixed>> */
    return $builder->toArray()['operations'];
}

/**
 * @return list<string>
 */
function builderSummary(InstructionsBuilder $builder): array
{
    return array_map(
        static fn(array $op): string => $op['op'] . ' ' . $op['name'] . (match ($op['op']) {
            'cloneBlock' => ' ' . $op['count'],
            'setValue' => ' ' . json_encode($op['value']),
            default => '',
        }),
        builderOps($builder),
    );
}

function builderPng(): Image
{
    return Image::fromFile(fixture('pixel.png'));
}

function builderTable(): Table
{
    return Table::make()->row(['x']);
}

it('is created from DocPlan::instructions()', function (): void {
    expect(DocPlan::instructions())->toBeInstanceOf(InstructionsBuilder::class);
});

it('emits ops in call order', function (): void {
    $builder = DocPlan::instructions()
        ->setValue('a', 'x', 5)
        ->setImage('logo', Image::fromFile(fixture('pixel.png'), width: 10, height: '2cm', ratio: false), 2)
        ->table('t', Table::make()->row(['c']))
        ->cloneBlock('b', 3)
        ->deleteBlock('c')
        ->setValue('d', 1.0);

    $ops = builderOps($builder);

    expect(array_column($ops, 'op'))->toBe(['setValue', 'setImage', 'setTable', 'cloneBlock', 'deleteBlock', 'setValue'])
        ->and($ops[0])->toBe(['op' => 'setValue', 'name' => 'a', 'value' => 'x', 'limit' => 5])
        ->and($ops[1])->toMatchArray(['name' => 'logo', 'width' => 10, 'height' => '2cm', 'ratio' => false, 'limit' => 2])
        ->and($ops[2]['table'])->toBe(['rows' => [['cells' => ['c']]]])
        ->and($ops[3])->toBe(['op' => 'cloneBlock', 'name' => 'b', 'count' => 3]);
});

it('accepts a TableSpec for table()', function (): void {
    $spec = Table::make()->row(['c'])->build();

    expect(builderOps(DocPlan::instructions()->table('t', $spec)))->toHaveCount(1);
    expect($spec)->toBeInstanceOf(TableSpec::class);
});

it('sets options and builds Instructions', function (): void {
    $builder = DocPlan::instructions()->macroChars('[[', ']]')->escape(true)->setValue('a', null);
    $json = $builder->toJson();

    expect($builder->build())->toBeInstanceOf(Instructions::class)
        ->and($builder->toArray()['options'])->toBe(['macroOpening' => '[[', 'macroClosing' => ']]', 'escape' => true])
        ->and($json)->toBe(json_encode($builder->toArray(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION))
        ->and(Instructions::fromJson($json)->toArray())->toBe($builder->toArray());
});

it('omits options when none are set', function (): void {
    expect(DocPlan::instructions()->toArray())->toBe(['version' => Instructions::VERSION, 'operations' => []]);
});

it('rejects invalid input eagerly', function (): void {
    DocPlan::instructions()->setValue('', 'x');
})->throws(InvalidArgumentException::class);

it('expands a flat repeatBlock', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('items', [['title' => 'A'], ['title' => 'B']]);

    expect(builderSummary($builder))->toBe([
        'cloneBlock items 2',
        'setValue title#1 "A"',
        'setValue title#2 "B"',
    ]);
});

it('dispatches by value type', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('items', [[
        'photo' => builderPng(),
        'summary' => builderTable(),
        'spec' => builderTable()->build(),
        'x' => null,
        'n' => 3,
        'f' => 1.5,
        'b' => false,
    ]]);

    $ops = builderOps($builder);

    expect(array_map(static fn(array $o): string => $o['op'] . ' ' . $o['name'], $ops))->toBe([
        'cloneBlock items',
        'setImage photo#1',
        'setTable summary#1',
        'setTable spec#1',
        'setValue x#1',
        'setValue n#1',
        'setValue f#1',
        'setValue b#1',
    ])
        ->and($ops[4]['value'])->toBeNull()
        ->and($ops[1]['src'])->toStartWith('data:image/png;base64,');
});

it('keeps image sizing in repeated images', function (): void {
    $ops = builderOps(DocPlan::instructions()->repeatBlock('i', [['p' => Image::fromFile(fixture('pixel.png'), width: 50, ratio: true)]]));

    expect($ops[1])->toMatchArray(['width' => 50, 'ratio' => true]);
});

it('expands one level of nesting', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('items', [
        ['lines' => [['text' => 'x'], ['text' => 'y']]],
        ['lines' => []],
    ]);

    expect(builderSummary($builder))->toBe([
        'cloneBlock items 2',
        'cloneBlock lines#1 2',
        'setValue text#1#1 "x"',
        'setValue text#1#2 "y"',
        'cloneBlock lines#2 0',
    ]);
});

it('fills keys missing from some rows with null', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('items', [['a' => 1, 'b' => 2], ['a' => 3]]);

    expect(builderSummary($builder))->toBe([
        'cloneBlock items 2',
        'setValue a#1 1',
        'setValue b#1 2',
        'setValue a#2 3',
        'setValue b#2 null',
    ]);
});

it('uses first-appearance key order across all rows', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('i', [['a' => 1], ['b' => 2, 'a' => 3]]);

    expect(builderSummary($builder))->toBe([
        'cloneBlock i 2',
        'setValue a#1 1',
        'setValue b#1 null',
        'setValue a#2 3',
        'setValue b#2 2',
    ]);
});

it('fills missing keys across nested rows with null', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('items', [
        ['lines' => [['t' => 'x', 'u' => 'p'], ['t' => 'y']]],
        ['lines' => [['u' => 'q']]],
    ]);

    expect(builderSummary($builder))->toBe([
        'cloneBlock items 2',
        'cloneBlock lines#1 2',
        'setValue t#1#1 "x"',
        'setValue u#1#1 "p"',
        'setValue t#1#2 "y"',
        'setValue u#1#2 null',
        'cloneBlock lines#2 1',
        'setValue t#2#1 null',
        'setValue u#2#1 "q"',
    ]);
});

it('dispatches nested values by type', function (): void {
    $ops = builderOps(DocPlan::instructions()->repeatBlock('items', [
        ['lines' => [['photo' => builderPng(), 'tbl' => builderTable()]]],
    ]));

    expect(array_map(static fn(array $o): string => $o['op'] . ' ' . $o['name'], $ops))->toBe([
        'cloneBlock items',
        'cloneBlock lines#1',
        'setImage photo#1#1',
        'setTable tbl#1#1',
    ]);
});

it('removes a block that is missing in a row', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('items', [
        ['name' => 'a', 'lines' => [['t' => 'x']]],
        ['name' => 'b'],
    ]);

    expect(builderSummary($builder))->toBe([
        'cloneBlock items 2',
        'setValue name#1 "a"',
        'cloneBlock lines#1 1',
        'setValue t#1#1 "x"',
        'setValue name#2 "b"',
        'cloneBlock lines#2 0',
    ]);
});

it('removes a block that is null in a row', function (): void {
    $builder = DocPlan::instructions()->repeatBlock('items', [
        ['lines' => null],
        ['lines' => [['t' => 'x']]],
    ]);

    expect(builderSummary($builder))->toBe([
        'cloneBlock items 2',
        'cloneBlock lines#1 0',
        'cloneBlock lines#2 1',
        'setValue t#2#1 "x"',
    ]);
});

it('rejects a block key holding a scalar in another row', function (): void {
    DocPlan::instructions()->repeatBlock('items', [['lines' => [['t' => 'x']]], ['lines' => 'oops']]);
})->throws(InvalidArgumentException::class);

it('removes a block with no rows', function (): void {
    expect(builderSummary(DocPlan::instructions()->repeatBlock('items', [])))->toBe(['cloneBlock items 0']);
});

it('rejects nesting deeper than one level', function (): void {
    DocPlan::instructions()->repeatBlock('items', [['lines' => [['deep' => [['x' => 1]]]]]]);
})->throws(InvalidArgumentException::class);

it('rejects non-list rows', function (): void {
    DocPlan::instructions()->repeatBlock('items', ['a' => ['t' => 'x']]);
})->throws(InvalidArgumentException::class);

it('rejects rows that are not arrays', function (): void {
    DocPlan::instructions()->repeatBlock('items', ['x']);
})->throws(InvalidArgumentException::class);

it('rejects non-string keys', function (): void {
    DocPlan::instructions()->repeatBlock('items', [['a', 'b']]);
})->throws(InvalidArgumentException::class);

it('rejects non-string keys in nested rows', function (): void {
    DocPlan::instructions()->repeatBlock('items', [['lines' => [['a']]]]);
})->throws(InvalidArgumentException::class);

it('rejects nested rows that are not arrays', function (): void {
    DocPlan::instructions()->repeatBlock('items', [['lines' => ['x']]]);
})->throws(InvalidArgumentException::class);

it('rejects unsupported value types', function (mixed $value): void {
    DocPlan::instructions()->repeatBlock('items', [['k' => $value]]);
})->with([
    'object' => [new stdClass()],
    'associative array' => [['a' => 1]],
])->throws(InvalidArgumentException::class);

it('rejects unsupported value types in nested rows', function (): void {
    DocPlan::instructions()->repeatBlock('items', [['lines' => [['k' => new stdClass()]]]]);
})->throws(InvalidArgumentException::class);

it('leaves earlier operations untouched when repeatBlock fails', function (): void {
    $builder = DocPlan::instructions()->setValue('before', 'x');
    $before = $builder->toArray();

    expect(fn() => $builder->repeatBlock('items', [['title' => 'A'], ['title' => new stdClass()]]))
        ->toThrow(InvalidArgumentException::class);

    expect($builder->toArray())->toBe($before);
});
