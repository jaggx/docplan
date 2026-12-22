<?php

declare(strict_types=1);

use Jaggx\DocPlan\Exception\InvalidInstructions;
use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Operation\SetTable;
use Jaggx\DocPlan\Instructions\Operation\SetValue;

function parserOps(array ...$ops): array
{
    return ['version' => Instructions::VERSION, 'operations' => $ops];
}

function parserPng(): string
{
    return 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1a\nabc");
}

it('round-trips', function () {
    $i = exampleInstructions();

    expect(Instructions::fromJson($i->toJson())->toArray())->toBe($i->toArray())
        ->and(Instructions::fromArray($i->toArray())->toArray())->toBe($i->toArray());
});

it('round-trips pretty json and null values', function () {
    $i = new Instructions(new Jaggx\DocPlan\Instructions\Options(), [new SetValue('a', null), new SetValue('b', 1.5), new SetValue('c', false)]);

    expect(Instructions::fromJson($i->toJson(JSON_PRETTY_PRINT))->toArray())->toBe($i->toArray());
});

it('rejects with a path', function (array|string $input, string $path, string $fragment) {
    try {
        is_string($input) ? Instructions::fromJson($input) : Instructions::fromArray($input);
        $this->fail('expected InvalidInstructions');
    } catch (InvalidInstructions $e) {
        expect($e->path)->toBe($path)
            ->and($e->getMessage())->toContain($fragment)->toStartWith("Invalid instructions at {$path}: ");
    }
})->with(function () {
    $row = fn(array $cells) => ['cells' => $cells];
    $table = fn(array $rows, array $extra = []) => parserOps(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => $rows] + $extra]);

    return [
        'syntax error' => ['{', '$', 'Syntax error'],
        'scalar root' => ['5', '$', 'must be an object'],
        'list root' => ['[1]', '$', 'must be an object'],
        'empty object' => [[], 'version', 'is required'],
        'version 1' => [['version' => 1, 'operations' => [['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [
            ['header' => true, 'cells' => [['content' => [['text' => 'a', 'font' => 'Arial']], 'colspan' => 2]]],
        ]]]]], 'version', 'unsupported version 1'],
        'version 3' => [['version' => 3, 'operations' => []], 'version', 'unsupported version 3'],
        'version string' => [['version' => '2', 'operations' => []], 'version', 'must be an integer'],
        'operations missing' => [['version' => Instructions::VERSION], 'operations', 'is required'],
        'operations object' => [['version' => Instructions::VERSION, 'operations' => ['a' => 1]], 'operations', 'must be a list'],
        'unknown root key' => [['version' => Instructions::VERSION, 'operations' => [], 'extra' => 1], 'extra', 'unknown key'],
        'op not object' => [parserOps(...[['x']]) , 'operations[0]', 'must be an object'],
        'op missing' => [parserOps(['name' => 'a']), 'operations[0].op', 'is required'],
        'op not string' => [parserOps(['op' => 5]), 'operations[0].op', 'must be a string'],
        'unknown op' => [parserOps(['op' => 'cloneRow']), 'operations[0].op', 'unknown operation cloneRow'],
        'name missing' => [parserOps(['op' => 'setValue', 'value' => 1]), 'operations[0].name', 'is required'],
        'name empty' => [parserOps(['op' => 'setValue', 'name' => '', 'value' => 1]), 'operations[0].name', 'must not be empty'],
        'name not string' => [parserOps(['op' => 'deleteBlock', 'name' => 3]), 'operations[0].name', 'must be a string'],
        'value missing' => [parserOps(['op' => 'setValue', 'name' => 'a']), 'operations[0].value', 'is required'],
        'value array' => [parserOps(['op' => 'setValue', 'name' => 'a', 'value' => []]), 'operations[0].value', 'must be a scalar or null'],
        'limit typo' => [parserOps(['op' => 'setValue', 'name' => 'a', 'value' => 1, 'lmit' => 1]), 'operations[0].lmit', 'unknown key'],
        'limit string' => [parserOps(['op' => 'setValue', 'name' => 'a', 'value' => 1, 'limit' => '1']), 'operations[0].limit', 'must be an integer'],
        'limit zero' => [parserOps(['op' => 'setValue', 'name' => 'a', 'value' => 1, 'limit' => 0]), 'operations[0].limit', 'must be >= 1'],
        'width typo' => [parserOps(['op' => 'setImage', 'name' => 'a', 'src' => parserPng(), 'widht' => 1]), 'operations[0].widht', 'unknown key'],
        'src missing' => [parserOps(['op' => 'setImage', 'name' => 'a']), 'operations[0].src', 'is required'],
        'src not string' => [parserOps(['op' => 'setImage', 'name' => 'a', 'src' => 1]), 'operations[0].src', 'must be a string'],
        'src bad' => [parserOps(['op' => 'setImage', 'name' => 'a', 'src' => 'http://x/y.png']), 'operations[0].src', 'not a base64 data URI'],
        'width array' => [parserOps(['op' => 'setImage', 'name' => 'a', 'src' => parserPng(), 'width' => [1]]), 'operations[0].width', 'must be an integer or a string'],
        'width bad unit' => [parserOps(['op' => 'setImage', 'name' => 'a', 'src' => parserPng(), 'width' => '5 apples']), 'operations[0].width', 'must be a number'],
        'ratio string' => [parserOps(['op' => 'setImage', 'name' => 'a', 'src' => parserPng(), 'ratio' => 'yes']), 'operations[0].ratio', 'must be a boolean'],
        'count missing' => [parserOps(['op' => 'cloneBlock', 'name' => 'a']), 'operations[0].count', 'is required'],
        'count negative' => [parserOps(['op' => 'cloneBlock', 'name' => 'a', 'count' => -1]), 'operations[0].count', 'must be >= 0'],
        'delete extra key' => [parserOps(['op' => 'deleteBlock', 'name' => 'a', 'count' => 1]), 'operations[0].count', 'unknown key'],
        'table missing' => [parserOps(['op' => 'setTable', 'name' => 'a']), 'operations[0].table', 'is required'],
        'table not object' => [parserOps(['op' => 'setTable', 'name' => 'a', 'table' => 'x']), 'operations[0].table', 'must be an object'],
        'table rows missing' => [parserOps(['op' => 'setTable', 'name' => 'a', 'table' => []]), 'operations[0].table.rows', 'is required'],
        'table rows empty' => [$table([]), 'operations[0].table.rows', 'must be a non-empty list of rows'],
        'table rows object' => [$table(['a' => 1]), 'operations[0].table.rows', 'must be a list'],
        'table typo' => [$table([$row(['a'])], ['colums' => [1]]), 'operations[0].table.colums', 'unknown key'],
        'table style type' => [$table([$row(['a'])], ['style' => 5]), 'operations[0].table.style', 'must be a string or an object'],
        'table style typo' => [$table([$row(['a'])], ['style' => ['borderSise' => 1]]), 'operations[0].table.style.borderSise', 'unknown key'],
        'table style side colour without size' => [$table([$row(['a'])], ['style' => ['borderTopColor' => 'FF0000']]), 'operations[0].table.style.borderTopColor', 'requires borderTopSize or borderSize'],
        'table style borderStyle' => [$table([$row(['a'])], ['style' => ['borderStyle' => 'dashed']]), 'operations[0].table.style.borderStyle', 'unknown key'],
        'table style bgColor' => [$table([$row(['a'])], ['style' => ['bgColor' => 'FF0000']]), 'operations[0].table.style.bgColor', 'unknown key'],
        'table style bad' => [$table([$row(['a'])], ['style' => ['unit' => 'em']]), 'operations[0].table.style.unit', 'must be one of nil, auto, pct, dxa'],
        'table style width negative' => [$table([$row(['a'])], ['style' => ['width' => -1]]), 'operations[0].table.style.width', 'must be >= 0'],
        'table columns not list' => [$table([$row(['a'])], ['columns' => 'x']), 'operations[0].table.columns', 'must be a list'],
        'table columns bad' => [$table([$row(['a'])], ['columns' => [0]]), 'operations[0].table.columns', 'positive integers'],
        'overlapping span' => [$table([$row([['content' => 'a'], ['content' => 'b', 'rowspan' => 2]]), $row([['content' => 'c', 'gridSpan' => 2]])]), 'operations[0].table.rows', 'row 1 cell overlaps a rowspan'],
        'ragged rows' => [$table([$row(['a', 'b']), $row(['c'])], ['columns' => [1, 2]]), 'operations[0].table.rows', 'row 1 spans'],
        'row not object' => [$table(['x']), 'operations[0].table.rows[0]', 'must be an object'],
        'row cells missing' => [$table([[]]), 'operations[0].table.rows[0].cells', 'is required'],
        'row cells empty' => [$table([$row([])]), 'operations[0].table.rows[0].cells', 'non-empty list'],
        'row cells object' => [$table([$row(['a' => 'x'])]), 'operations[0].table.rows[0].cells', 'must be a list'],
        'row typo' => [$table([['cells' => ['a'], 'hieght' => 1]]), 'operations[0].table.rows[0].hieght', 'unknown key'],
        'row height type' => [$table([['cells' => ['a'], 'height' => 'x']]), 'operations[0].table.rows[0].height', 'must be an integer'],
        'row height negative' => [$table([['cells' => ['a'], 'height' => -1]]), 'operations[0].table.rows[0].height', 'must be >= 0'],
        'row tblHeader type' => [$table([['cells' => ['a'], 'tblHeader' => 1]]), 'operations[0].table.rows[0].tblHeader', 'must be a boolean'],
        'row header renamed' => [$table([['cells' => ['a'], 'header' => true]]), 'operations[0].table.rows[0].header', 'unknown key'],
        'row exactHeight without height' => [$table([['cells' => ['a'], 'exactHeight' => true]]), 'operations[0].table.rows[0].exactHeight', 'requires height'],
        'row cantSplit type' => [$table([['cells' => ['a'], 'cantSplit' => 1]]), 'operations[0].table.rows[0].cantSplit', 'must be a boolean'],
        'cell type' => [$table([$row([5])]), 'operations[0].table.rows[0].cells[0]', 'must be a string or an object'],
        'cell content missing' => [$table([$row([['alignment' => 'end']])]), 'operations[0].table.rows[0].cells[0].content', 'is required'],
        'cell typo' => [$table([$row([['content' => 'a', 'bgColour' => 'FFFFFF']])]), 'operations[0].table.rows[0].cells[0].bgColour', 'unknown key'],
        'cell alignment' => [$table([$row([['content' => 'a', 'alignment' => 'middle']])]), 'operations[0].table.rows[0].cells[0].alignment', 'must be one of start, center, end, both'],
        'cell bgColor' => [$table([$row([['content' => 'a', 'bgColor' => 'red']])]), 'operations[0].table.rows[0].cells[0].bgColor', 'must be a 6-digit hex colour or auto'],
        'cell gridSpan' => [$table([$row([['content' => 'a', 'gridSpan' => 0]])]), 'operations[0].table.rows[0].cells[0].gridSpan', 'must be >= 1'],
        'cell colspan renamed' => [$table([$row([['content' => 'a', 'colspan' => 2]])]), 'operations[0].table.rows[0].cells[0].colspan', 'unknown key'],
        'cell side colour without size' => [$table([$row([['content' => 'a', 'borderTopColor' => 'FF0000']])]), 'operations[0].table.rows[0].cells[0].borderTopColor', 'requires borderTopSize or borderSize'],
        'cell colour without size' => [$table([$row([['content' => 'a', 'borderColor' => 'FF0000']])]), 'operations[0].table.rows[0].cells[0].borderColor', 'requires a border size'],
        'cell noWrap type' => [$table([$row([['content' => 'a', 'noWrap' => 'no']])]), 'operations[0].table.rows[0].cells[0].noWrap', 'must be a boolean'],
        'cell pattern' => [$table([$row([['content' => 'a', 'pattern' => 'solid']])]), 'operations[0].table.rows[0].cells[0].pattern', 'unknown key'],
        'cell content type' => [$table([$row([['content' => 5]])]), 'operations[0].table.rows[0].cells[0].content', 'must be a string or a list'],
        'cell content empty' => [$table([$row([['content' => []]])]), 'operations[0].table.rows[0].cells[0].content', 'non-empty list'],
        'run not object' => [$table([$row([['content' => ['x']]])]), 'operations[0].table.rows[0].cells[0].content[0]', 'must be an object'],
        'run text missing' => [$table([$row([['content' => [['bold' => true]]]])]), 'operations[0].table.rows[0].cells[0].content[0].text', 'is required'],
        'run typo' => [$table([$row([['content' => [['text' => 'a', 'bolt' => true]]]])]), 'operations[0].table.rows[0].cells[0].content[0].bolt', 'unknown key'],
        'run font renamed' => [$table([$row([['content' => [['text' => 'a', 'font' => 'Arial']]]])]), 'operations[0].table.rows[0].cells[0].content[0].font', 'unknown key'],
        'run underline boolean' => [$table([$row([['content' => [['text' => 'a', 'underline' => true]]]])]), 'operations[0].table.rows[0].cells[0].content[0].underline', 'must be a string'],
        'run underline unknown' => [$table([$row([['content' => [['text' => 'a', 'underline' => 'bold']]]])]), 'operations[0].table.rows[0].cells[0].content[0].underline', 'must be one of none, dash, '],
        'run size type' => [$table([$row([['content' => [['text' => 'a', 'size' => 'big']]]])]), 'operations[0].table.rows[0].cells[0].content[0].size', 'must be a number'],
        'run colour' => [$table([$row([['content' => [['text' => 'a', 'color' => 'red']]]])]), 'operations[0].table.rows[0].cells[0].content[0].color', 'hex'],
        'run second row path' => [$table([$row(['a']), $row(['b', ['content' => [['text' => 'a', 'color' => 'red']]]])]), 'operations[0].table.rows[1].cells[1].content[0].color', 'hex'],
        'options not object' => [['version' => Instructions::VERSION, 'options' => 5, 'operations' => []], 'options', 'must be an object'],
        'escape string' => [['version' => Instructions::VERSION, 'options' => ['escape' => 'yes'], 'operations' => []], 'options.escape', 'must be a boolean'],
        'options typo' => [['version' => Instructions::VERSION, 'options' => ['foo' => 1], 'operations' => []], 'options.foo', 'unknown key'],
        'opening type' => [['version' => Instructions::VERSION, 'options' => ['macroOpening' => 1], 'operations' => []], 'options.macroOpening', 'must be a string'],
        'opening empty' => [['version' => Instructions::VERSION, 'options' => ['macroOpening' => ''], 'operations' => []], 'options.macroOpening', 'must not be empty'],
        'second op path' => [parserOps(['op' => 'deleteBlock', 'name' => 'a'], ['op' => 'cloneBlock', 'name' => 'b', 'count' => 'x']), 'operations[1].count', 'must be an integer'],
    ];
});

it('parses a bare-string cell and an image with every option', function () {
    $i = Instructions::fromArray(parserOps(
        ['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['a']]]]],
        ['op' => 'setImage', 'name' => 'i', 'src' => parserPng(), 'width' => '2cm', 'height' => 10, 'ratio' => false, 'limit' => 2],
    ));

    expect($i->operations[0])->toBeInstanceOf(SetTable::class)
        ->and($i->operations[0]->table->rows[0]->cells[0]->content)->toBe('a')
        ->and($i->operations[1]->toArray())->toMatchArray(['width' => '2cm', 'height' => 10, 'ratio' => false, 'limit' => 2]);
});

it('keeps image decoding errors at the src path', function () {
    try {
        Instructions::fromArray(parserOps(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,' . base64_encode('GIF89a....')]));
        $this->fail('expected InvalidInstructions');
    } catch (InvalidInstructions $e) {
        expect($e->path)->toBe('operations[0].src')->and($e->getMessage())->toContain('does not match declared type image/png');
    }
});
