<?php

declare(strict_types=1);

use Jaggx\DocPlan\Instructions\Instructions;
use JsonSchema\Constraints\Constraint;
use JsonSchema\Validator;

const SCHEMA_ID = 'https://github.com/jaggx/docplan/resources/schema/v2.json';

function schemaPath(): string
{
    return dirname(__DIR__, 2) . '/resources/schema/v2.json';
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
    return ['version' => Instructions::VERSION, 'operations' => [$op]];
}

/**
 * @param  array<string, mixed>  $cell
 * @return array<string, mixed>
 */
function tableDoc(array|string $cell): array
{
    return docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => [$cell]]]]]);
}

/**
 * @param  array<string, mixed>  $style
 * @return array<string, mixed>
 */
function styleDoc(array $style): array
{
    return docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => $style, 'rows' => [['cells' => ['x']]]]]);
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
    'no operations' => [['version' => Instructions::VERSION, 'operations' => []]],
    'null value' => [docWith(['op' => 'setValue', 'name' => 'a', 'value' => null])],
    'unit-less and auto dimensions' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'width' => '50%', 'height' => 'auto'])],
    'upper-case dimensions' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'width' => '3.5CM', 'height' => 'AUTO'])],
    'row exactHeight false without height' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'exactHeight' => false]]]])],
    'row cantSplit and exactHeight' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'height' => 300, 'cantSplit' => true, 'exactHeight' => true]]]])],
    'table style with every new key' => [styleDoc([
        'borderTopSize' => 12, 'borderTopColor' => 'FF0000', 'borderLeftSize' => 4, 'borderLeftColor' => '00FF00',
        'borderRightSize' => 4, 'borderRightColor' => '0000FF', 'borderBottomSize' => 4, 'borderBottomColor' => '000000',
        'borderInsideHSize' => 2, 'borderInsideHColor' => 'CCCCCC', 'borderInsideVSize' => 2, 'borderInsideVColor' => 'CCCCCC',
        'cellMarginTop' => 0, 'cellMarginLeft' => 100, 'cellMarginRight' => 100, 'cellMarginBottom' => 0,
        'cellSpacing' => 20, 'indent' => 240, 'bidiVisual' => true,
    ])],
    'table side colour with shorthand size' => [styleDoc(['borderSize' => 4, 'borderInsideHColor' => 'FF0000'])],
    'legacy table borderColor alone' => [styleDoc(['borderColor' => 'FF0000'])],
    'cell with every new key' => [tableDoc([
        'content' => 'x', 'borderSize' => 4, 'borderColor' => 'FF0000', 'borderStyle' => 'dashed',
        'borderTopSize' => 8, 'borderTopColor' => '00FF00', 'borderTopStyle' => 'double',
        'borderLeftSize' => 8, 'borderLeftColor' => '00FF00', 'borderLeftStyle' => 'dotted',
        'borderRightSize' => 8, 'borderRightColor' => '00FF00', 'borderRightStyle' => 'single',
        'borderBottomSize' => 8, 'borderBottomColor' => '00FF00', 'borderBottomStyle' => 'thick',
        'paddingTop' => 0, 'paddingLeft' => 100, 'paddingRight' => 100, 'paddingBottom' => 0,
        'textDirection' => 'btLr', 'noWrap' => false,
    ])],
    'cell shorthand colour with one side size' => [tableDoc(['content' => 'x', 'borderColor' => 'FF0000', 'borderTopSize' => 8])],
    'cell side style with shorthand size' => [tableDoc(['content' => 'x', 'borderSize' => 4, 'borderTopStyle' => 'double'])],
    'PHPWord-only values' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => ['unit' => 'nil'], 'rows' => [['cells' => [['content' => 'x', 'valign' => 'both', 'bgColor' => 'auto']]]]]])],
    'zero table width and row height' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => ['width' => 0], 'rows' => [['cells' => ['x'], 'height' => 0]]]])],
    'table style name' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => 'Grid', 'rows' => [['cells' => ['x']]]]])],
]);

it('rejects what the parser rejects', function (array $document): void {
    expect(schemaAccepts($document))->toBeFalse();
})->with([
    'unknown op' => [docWith(['op' => 'explode', 'name' => 'a'])],
    'missing op' => [docWith(['name' => 'a'])],
    'unknown key at op level' => [docWith(['op' => 'setValue', 'name' => 'a', 'value' => 'x', 'lmit' => 2])],
    'unknown key on setImage' => [docWith(['op' => 'setImage', 'name' => 'a', 'src' => 'data:image/png;base64,AAAA', 'widht' => 5])],
    'unknown key at root' => [['version' => Instructions::VERSION, 'operations' => [], 'extra' => true]],
    'unknown key in options' => [['version' => Instructions::VERSION, 'operations' => [], 'options' => ['escpae' => true]]],
    'unknown key in cell' => [tableDoc(['content' => 'x', 'colspn' => 2])],
    'unknown key in run' => [tableDoc(['content' => [['text' => 'x', 'bld' => true]]])],
    'unknown key in row' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'hieght' => 3]]]])],
    'unknown key in table' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x']]], 'col' => []]])],
    'unknown key in style' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['style' => ['border' => 1], 'rows' => [['cells' => ['x']]]]])],
    'version 1' => [['version' => 1, 'operations' => []]],
    'version as string' => [['version' => '2', 'operations' => []]],
    'missing version' => [['operations' => []]],
    'missing operations' => [['version' => Instructions::VERSION]],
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
    'escape as string' => [['version' => Instructions::VERSION, 'operations' => [], 'options' => ['escape' => 'yes']]],
    'empty macroOpening' => [['version' => Instructions::VERSION, 'operations' => [], 'options' => ['macroOpening' => '']]],
    'bad cell alignment' => [tableDoc(['content' => 'x', 'alignment' => 'left'])],
    'upper-case auto colour' => [tableDoc(['content' => 'x', 'bgColor' => 'AUTO'])],
    'bad valign' => [tableDoc(['content' => 'x', 'valign' => 'middle'])],
    'bad bgColor' => [tableDoc(['content' => 'x', 'bgColor' => '#F2F2F2'])],
    'bad run colour' => [tableDoc(['content' => [['text' => 'x', 'color' => 'red']]])],
    'gridSpan 0' => [tableDoc(['content' => 'x', 'gridSpan' => 0])],
    'old colspan key' => [tableDoc(['content' => 'x', 'colspan' => 2])],
    'old header key' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'header' => true]]]])],
    'old font key' => [tableDoc(['content' => [['text' => 'x', 'font' => 'Arial']]])],
    'boolean underline' => [tableDoc(['content' => [['text' => 'x', 'underline' => true]]])],
    'unknown underline' => [tableDoc(['content' => [['text' => 'x', 'underline' => 'bold']]])],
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
    'table side colour without size' => [styleDoc(['borderTopColor' => 'FF0000'])],
    'negative cellSpacing' => [styleDoc(['cellSpacing' => -1])],
    'negative table borderSize' => [styleDoc(['borderSize' => -1])],
    'table borderStyle' => [styleDoc(['borderStyle' => 'dashed'])],
    'table bgColor' => [styleDoc(['bgColor' => 'FF0000'])],
    'table firstRow' => [styleDoc(['firstRow' => []])],
    'table position' => [styleDoc(['position' => []])],
    'bad cell borderStyle' => [tableDoc(['content' => 'x', 'borderSize' => 4, 'borderStyle' => 'groove'])],
    'cell side colour without size' => [tableDoc(['content' => 'x', 'borderLeftSize' => 4, 'borderTopColor' => 'FF0000'])],
    'cell colour without any size' => [tableDoc(['content' => 'x', 'borderColor' => 'FF0000'])],
    'cell style without any size' => [tableDoc(['content' => 'x', 'borderStyle' => 'dashed'])],
    'negative cell padding' => [tableDoc(['content' => 'x', 'paddingLeft' => -1])],
    'bad textDirection' => [tableDoc(['content' => 'x', 'textDirection' => 'rl'])],
    'cell shading' => [tableDoc(['content' => 'x', 'shading' => []])],
    'negative table width' => [styleDoc(['width' => -1])],
    'negative row height' => [docWith(['op' => 'setTable', 'name' => 't', 'table' => ['rows' => [['cells' => ['x'], 'height' => -1]]]])],
    'operations as object' => [['version' => Instructions::VERSION, 'operations' => ['a' => 1]]],
]);
