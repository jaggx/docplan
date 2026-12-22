<?php

declare(strict_types=1);

use JsonSchema\Constraints\Constraint;
use JsonSchema\Validator;

const SCHEMA_ID = 'https://github.com/jaggx/docplan/resources/schema/v1.json';

function schemaPath(): string
{
    return dirname(__DIR__, 2) . '/resources/schema/v1.json';
}

/**
 * @param  array<mixed>|string  $document
 */
function schemaAccepts(array|string $document): bool
{
    $json = is_string($document) ? $document : json_encode($document, JSON_THROW_ON_ERROR);
    $schema = json_decode((string) file_get_contents(schemaPath()), false, 512, JSON_THROW_ON_ERROR);
    $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);

    $validator = new Validator();
    $validator->validate($data, $schema, Constraint::CHECK_MODE_NORMAL);

    return $validator->isValid();
}

/**
 * @param  array<string, mixed>  $op
 * @return array<string, mixed>
 */
function docWith(array $op): array
{
    return ['version' => 1, 'operations' => [$op]];
}

/**
 * @param  array<string, mixed>  $cell
 * @return array<string, mixed>
 */
function tableDoc(array|string $cell): array
{
    return docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => [$cell]]]]]);
}

it('is valid JSON with the published id', function (): void {
    $schema = json_decode((string) file_get_contents(schemaPath()), true, 512, JSON_THROW_ON_ERROR);

    expect($schema['$id'])->toBe(SCHEMA_ID);
});

it('accepts what the library produces', function (): void {
    expect(schemaAccepts(exampleInstructions()->toJson()))->toBeTrue();
});

it('accepts minimal documents', function (array $document): void {
    expect(schemaAccepts($document))->toBeTrue();
})->with([
    'no operations' => [['version' => 1, 'operations' => []]],
    'null value' => [docWith(['op' => 'setValue', 'name' => 'a', 'value' => null])],
    'unit-less and auto dimensions' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'width' => '50%', 'height' => 'auto'])],
    'upper-case dimensions' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'width' => '3.5CM', 'height' => 'AUTO'])],
    'row cantSplit and exactHeight' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'height' => 300, 'cantSplit' => true, 'exactHeight' => true]]]])],
    'table style name' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => 'Grid', 'rows' => [['cells' => ['x']]]]])],
]);

it('rejects what the parser rejects', function (array $document): void {
    expect(schemaAccepts($document))->toBeFalse();
})->with([
    'unknown op' => [docWith(['op' => 'explode', 'name' => 'a'])],
    'missing op' => [docWith(['name' => 'a'])],
    'unknown key at op level' => [docWith(['op' => 'setValue', 'name' => 'a', 'value' => 'x', 'lmit' => 2])],
    'unknown key on setImage' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'widht' => 5])],
    'unknown key at root' => [['version' => 1, 'operations' => [], 'extra' => true]],
    'unknown key in options' => [['version' => 1, 'operations' => [], 'options' => ['escpae' => true]]],
    'unknown key in cell' => [tableDoc(['content' => 'x', 'colspn' => 2])],
    'unknown key in run' => [tableDoc(['content' => [['text' => 'x', 'bld' => true]]])],
    'unknown key in row' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'hieght' => 3]]]])],
    'unknown key in table' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x']]], 'col' => []]])],
    'unknown key in style' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => ['border' => 1], 'rows' => [['cells' => ['x']]]]])],
    'version 2' => [['version' => 2, 'operations' => []]],
    'version as string' => [['version' => '1', 'operations' => []]],
    'missing version' => [['operations' => []]],
    'missing operations' => [['version' => 1]],
    'setValue without value' => [docWith(['op' => 'setValue', 'name' => 'a'])],
    'setValue with array value' => [docWith(['op' => 'setValue', 'name' => 'a', 'value' => ['x']])],
    'empty name' => [docWith(['op' => 'deleteBlock', 'name' => ''])],
    'limit 0' => [docWith(['op' => 'setValue', 'name' => 'a', 'value' => 'x', 'limit' => 0])],
    'null limit' => [docWith(['op' => 'setValue', 'name' => 'a', 'value' => 'x', 'limit' => null])],
    'count -1' => [docWith(['op' => 'cloneBlock', 'name' => 'a', 'count' => -1])],
    'count missing' => [docWith(['op' => 'cloneBlock', 'name' => 'a'])],
    'count as string' => [docWith(['op' => 'cloneBlock', 'name' => 'a', 'count' => '2'])],
    'disallowed mime' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/webp;base64,AAAA'])],
    'not a data uri' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'https://example.com/a.png'])],
    'bad dimension' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'width' => '5 furlongs'])],
    'zero dimension' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'height' => 0])],
    'escape as string' => [['version' => 1, 'operations' => [], 'options' => ['escape' => 'yes']]],
    'empty macroOpening' => [['version' => 1, 'operations' => [], 'options' => ['macroOpening' => '']]],
    'bad cell alignment' => [tableDoc(['content' => 'x', 'alignment' => 'left'])],
    'bad valign' => [tableDoc(['content' => 'x', 'valign' => 'middle'])],
    'bad bgColor' => [tableDoc(['content' => 'x', 'bgColor' => '#F2F2F2'])],
    'bad run colour' => [tableDoc(['content' => [['text' => 'x', 'color' => 'red']]])],
    'colspan 0' => [tableDoc(['content' => 'x', 'colspan' => 0])],
    'rowspan 0' => [tableDoc(['content' => 'x', 'rowspan' => 0])],
    'empty run list' => [tableDoc(['content' => []])],
    'run size 0' => [tableDoc(['content' => [['text' => 'x', 'size' => 0]]])],
    'cell without content' => [tableDoc(['alignment' => 'end'])],
    'no rows' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => []]])],
    'row without cells' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => []]]]])],
    'zero column width' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['columns' => [0], 'rows' => [['cells' => ['x']]]]])],
    'bad style unit' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => ['unit' => 'em'], 'rows' => [['cells' => ['x']]]]])],
    'bad style layout' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => ['layout' => 'grid'], 'rows' => [['cells' => ['x']]]]])],
    'exactHeight without height' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'exactHeight' => true]]]])],
    'operations as object' => [['version' => 1, 'operations' => ['a' => 1]]],
]);
