<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions;

use Closure;
use Jaggx\DocPlan\Exception\InvalidInstructions;
use Jaggx\DocPlan\Instructions\Image\ImageData;
use Jaggx\DocPlan\Instructions\Image\InvalidImageData;
use Jaggx\DocPlan\Instructions\Operation\CloneBlock;
use Jaggx\DocPlan\Instructions\Operation\DeleteBlock;
use Jaggx\DocPlan\Instructions\Operation\Operation;
use Jaggx\DocPlan\Instructions\Operation\SetImage;
use Jaggx\DocPlan\Instructions\Operation\SetTable;
use Jaggx\DocPlan\Instructions\Operation\SetValue;
use Jaggx\DocPlan\Instructions\Table\CellSpec;
use Jaggx\DocPlan\Instructions\Table\RowSpec;
use Jaggx\DocPlan\Instructions\Table\RunSpec;
use Jaggx\DocPlan\Instructions\Table\TableSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;

/**
 * Turns untrusted arrays into typed instructions. The parser checks presence, types and
 * unknown keys itself, and maps value-object rejections onto the path of the offending node.
 */
final class Parser
{
    /**
     * @param  array<mixed>  $data
     */
    public function parse(array $data): Instructions
    {
        $root = $this->object($data, '$');
        $this->knownKeys($root, '', ['version', 'options', 'operations']);

        $version = $this->required($root, 'version', '');
        if (! is_int($version)) {
            throw InvalidInstructions::at('version', 'must be an integer');
        }
        if ($version !== Instructions::VERSION) {
            throw InvalidInstructions::at('version', "unsupported version {$version}");
        }

        $options = $this->options($root['options'] ?? null);
        $operations = $this->operations($this->required($root, 'operations', ''));

        return new Instructions($options, $operations);
    }

    private function options(mixed $node): Options
    {
        if ($node === null) {
            return new Options();
        }

        $o = $this->object($node, 'options');
        $this->knownKeys($o, 'options', ['macroOpening', 'macroClosing', 'escape']);

        return $this->build('options', fn(): Options => new Options(
            $this->optString($o, 'macroOpening', 'options'),
            $this->optString($o, 'macroClosing', 'options'),
            $this->optBool($o, 'escape', 'options'),
        ));
    }

    /**
     * @return list<Operation>
     */
    private function operations(mixed $node): array
    {
        $operations = [];
        foreach ($this->list($node, 'operations') as $i => $item) {
            $operations[] = $this->operation($item, "operations[{$i}]");
        }

        return $operations;
    }

    private function operation(mixed $node, string $path): Operation
    {
        $o = $this->object($node, $path);
        $op = $this->reqString($o, 'op', $path);

        return match ($op) {
            'setValue' => $this->setValue($o, $path),
            'setImage' => $this->setImage($o, $path),
            'cloneBlock' => $this->cloneBlock($o, $path),
            'deleteBlock' => $this->deleteBlock($o, $path),
            'setTable' => $this->setTable($o, $path),
            default => throw InvalidInstructions::at("{$path}.op", "unknown operation {$op}"),
        };
    }

    /**
     * @param  array<mixed>  $o
     */
    private function setValue(array $o, string $path): SetValue
    {
        $this->knownKeys($o, $path, ['op', 'name', 'value', 'limit']);
        $name = $this->reqString($o, 'name', $path);
        $value = $this->required($o, 'value', $path);
        if ($value !== null && ! is_scalar($value)) {
            throw InvalidInstructions::at("{$path}.value", 'must be a scalar or null');
        }
        $limit = $this->optInt($o, 'limit', $path);

        return $this->build($path, fn(): SetValue => new SetValue($name, $value, $limit));
    }

    /**
     * @param  array<mixed>  $o
     */
    private function setImage(array $o, string $path): SetImage
    {
        $this->knownKeys($o, $path, ['op', 'name', 'src', 'width', 'height', 'ratio', 'limit']);
        $name = $this->reqString($o, 'name', $path);
        $src = $this->reqString($o, 'src', $path);
        $width = $this->optDimension($o, 'width', $path);
        $height = $this->optDimension($o, 'height', $path);
        $ratio = $this->optBool($o, 'ratio', $path);
        $limit = $this->optInt($o, 'limit', $path);

        try {
            $image = ImageData::fromDataUri($src);
        } catch (InvalidImageData $e) {
            throw InvalidInstructions::at("{$path}.src", $e->getMessage());
        }

        return $this->build($path, fn(): SetImage => new SetImage($name, $image, $width, $height, $ratio, $limit));
    }

    /**
     * @param  array<mixed>  $o
     */
    private function cloneBlock(array $o, string $path): CloneBlock
    {
        $this->knownKeys($o, $path, ['op', 'name', 'count']);
        $name = $this->reqString($o, 'name', $path);
        $count = $this->reqInt($o, 'count', $path);

        return $this->build($path, fn(): CloneBlock => new CloneBlock($name, $count));
    }

    /**
     * @param  array<mixed>  $o
     */
    private function deleteBlock(array $o, string $path): DeleteBlock
    {
        $this->knownKeys($o, $path, ['op', 'name']);
        $name = $this->reqString($o, 'name', $path);

        return $this->build($path, fn(): DeleteBlock => new DeleteBlock($name));
    }

    /**
     * @param  array<mixed>  $o
     */
    private function setTable(array $o, string $path): SetTable
    {
        $this->knownKeys($o, $path, ['op', 'name', 'table']);
        $name = $this->reqString($o, 'name', $path);
        $table = $this->table($this->required($o, 'table', $path), "{$path}.table");

        return $this->build($path, fn(): SetTable => new SetTable($name, $table));
    }

    private function table(mixed $node, string $path): TableSpec
    {
        $t = $this->object($node, $path);
        $this->knownKeys($t, $path, ['style', 'columns', 'rows']);

        $style = $this->tableStyle($t['style'] ?? null, "{$path}.style");
        $columns = array_key_exists('columns', $t) && $t['columns'] !== null
            ? $this->list($t['columns'], "{$path}.columns")
            : [];

        $rows = [];
        foreach ($this->list($this->required($t, 'rows', $path), "{$path}.rows") as $i => $row) {
            $rows[] = $this->row($row, "{$path}.rows[{$i}]");
        }

        return $this->build($path, fn(): TableSpec => new TableSpec($style, $columns, $rows));
    }

    private function tableStyle(mixed $node, string $path): string|TableStyle|null
    {
        if ($node === null || is_string($node)) {
            return $node;
        }
        if (! is_array($node)) {
            throw InvalidInstructions::at($path, 'must be a string or an object');
        }

        $s = $this->object($node, $path);
        $this->knownKeys($s, $path, [
            'borderSize', 'borderColor', 'width', 'unit', 'alignment', 'cellMargin', 'layout',
            'borderTopSize', 'borderTopColor', 'borderLeftSize', 'borderLeftColor',
            'borderRightSize', 'borderRightColor', 'borderBottomSize', 'borderBottomColor',
            'borderInsideHSize', 'borderInsideHColor', 'borderInsideVSize', 'borderInsideVColor',
            'cellMarginTop', 'cellMarginLeft', 'cellMarginRight', 'cellMarginBottom',
            'cellSpacing', 'indent', 'bidiVisual',
        ]);

        return $this->build($path, fn(): TableStyle => new TableStyle(
            borderSize: $this->optInt($s, 'borderSize', $path),
            borderColor: $this->optString($s, 'borderColor', $path),
            width: $this->optInt($s, 'width', $path),
            unit: $this->optString($s, 'unit', $path),
            alignment: $this->optString($s, 'alignment', $path),
            cellMargin: $this->optInt($s, 'cellMargin', $path),
            layout: $this->optString($s, 'layout', $path),
            borderTopSize: $this->optInt($s, 'borderTopSize', $path),
            borderTopColor: $this->optString($s, 'borderTopColor', $path),
            borderLeftSize: $this->optInt($s, 'borderLeftSize', $path),
            borderLeftColor: $this->optString($s, 'borderLeftColor', $path),
            borderRightSize: $this->optInt($s, 'borderRightSize', $path),
            borderRightColor: $this->optString($s, 'borderRightColor', $path),
            borderBottomSize: $this->optInt($s, 'borderBottomSize', $path),
            borderBottomColor: $this->optString($s, 'borderBottomColor', $path),
            borderInsideHSize: $this->optInt($s, 'borderInsideHSize', $path),
            borderInsideHColor: $this->optString($s, 'borderInsideHColor', $path),
            borderInsideVSize: $this->optInt($s, 'borderInsideVSize', $path),
            borderInsideVColor: $this->optString($s, 'borderInsideVColor', $path),
            cellMarginTop: $this->optInt($s, 'cellMarginTop', $path),
            cellMarginLeft: $this->optInt($s, 'cellMarginLeft', $path),
            cellMarginRight: $this->optInt($s, 'cellMarginRight', $path),
            cellMarginBottom: $this->optInt($s, 'cellMarginBottom', $path),
            cellSpacing: $this->optInt($s, 'cellSpacing', $path),
            indent: $this->optInt($s, 'indent', $path),
            bidiVisual: $this->optBool($s, 'bidiVisual', $path),
        ));
    }

    private function row(mixed $node, string $path): RowSpec
    {
        $r = $this->object($node, $path);
        $this->knownKeys($r, $path, ['cells', 'height', 'tblHeader', 'cantSplit', 'exactHeight']);

        $cells = [];
        foreach ($this->list($this->required($r, 'cells', $path), "{$path}.cells") as $c => $cell) {
            $cells[] = $this->cell($cell, "{$path}.cells[{$c}]");
        }
        $height = $this->optInt($r, 'height', $path);
        $tblHeader = $this->optBool($r, 'tblHeader', $path) ?? false;
        $cantSplit = $this->optBool($r, 'cantSplit', $path) ?? false;
        $exactHeight = $this->optBool($r, 'exactHeight', $path) ?? false;

        return $this->build($path, fn(): RowSpec => new RowSpec($cells, $height, $tblHeader, $cantSplit, $exactHeight));
    }

    private function cell(mixed $node, string $path): CellSpec
    {
        if (is_string($node)) {
            return new CellSpec($node);
        }
        if (! is_array($node)) {
            throw InvalidInstructions::at($path, 'must be a string or an object');
        }

        $c = $this->object($node, $path);
        $this->knownKeys($c, $path, [
            'content', 'alignment', 'bgColor', 'valign', 'gridSpan', 'rowspan',
            'borderSize', 'borderColor', 'borderStyle',
            'borderTopSize', 'borderTopColor', 'borderTopStyle',
            'borderLeftSize', 'borderLeftColor', 'borderLeftStyle',
            'borderRightSize', 'borderRightColor', 'borderRightStyle',
            'borderBottomSize', 'borderBottomColor', 'borderBottomStyle',
            'paddingTop', 'paddingLeft', 'paddingRight', 'paddingBottom',
            'textDirection', 'noWrap',
        ]);

        $content = $this->cellContent($this->required($c, 'content', $path), "{$path}.content");

        return $this->build($path, fn(): CellSpec => new CellSpec(
            $content,
            alignment: $this->optString($c, 'alignment', $path),
            bgColor: $this->optString($c, 'bgColor', $path),
            valign: $this->optString($c, 'valign', $path),
            gridSpan: $this->optInt($c, 'gridSpan', $path) ?? 1,
            rowspan: $this->optInt($c, 'rowspan', $path) ?? 1,
            borderSize: $this->optInt($c, 'borderSize', $path),
            borderColor: $this->optString($c, 'borderColor', $path),
            borderStyle: $this->optString($c, 'borderStyle', $path),
            borderTopSize: $this->optInt($c, 'borderTopSize', $path),
            borderTopColor: $this->optString($c, 'borderTopColor', $path),
            borderTopStyle: $this->optString($c, 'borderTopStyle', $path),
            borderLeftSize: $this->optInt($c, 'borderLeftSize', $path),
            borderLeftColor: $this->optString($c, 'borderLeftColor', $path),
            borderLeftStyle: $this->optString($c, 'borderLeftStyle', $path),
            borderRightSize: $this->optInt($c, 'borderRightSize', $path),
            borderRightColor: $this->optString($c, 'borderRightColor', $path),
            borderRightStyle: $this->optString($c, 'borderRightStyle', $path),
            borderBottomSize: $this->optInt($c, 'borderBottomSize', $path),
            borderBottomColor: $this->optString($c, 'borderBottomColor', $path),
            borderBottomStyle: $this->optString($c, 'borderBottomStyle', $path),
            paddingTop: $this->optInt($c, 'paddingTop', $path),
            paddingLeft: $this->optInt($c, 'paddingLeft', $path),
            paddingRight: $this->optInt($c, 'paddingRight', $path),
            paddingBottom: $this->optInt($c, 'paddingBottom', $path),
            textDirection: $this->optString($c, 'textDirection', $path),
            noWrap: $this->optBool($c, 'noWrap', $path) ?? true,
        ));
    }

    /**
     * @return string|list<RunSpec>
     */
    private function cellContent(mixed $node, string $path): string|array
    {
        if (is_string($node)) {
            return $node;
        }
        if (! is_array($node) || ! array_is_list($node)) {
            throw InvalidInstructions::at($path, 'must be a string or a list');
        }

        $runs = [];
        foreach ($node as $k => $run) {
            $runs[] = $this->run($run, "{$path}[{$k}]");
        }

        return $runs;
    }

    private function run(mixed $node, string $path): RunSpec
    {
        $r = $this->object($node, $path);
        $this->knownKeys($r, $path, ['text', 'bold', 'italic', 'underline', 'size', 'color', 'name']);

        $text = $this->reqString($r, 'text', $path);
        $bold = $this->optBool($r, 'bold', $path);
        $italic = $this->optBool($r, 'italic', $path);
        $underline = $this->optString($r, 'underline', $path);
        $size = $r['size'] ?? null;
        if ($size !== null && ! is_int($size) && ! is_float($size)) {
            throw InvalidInstructions::at("{$path}.size", 'must be a number');
        }
        $color = $this->optString($r, 'color', $path);
        $name = $this->optString($r, 'name', $path);

        return $this->build($path, fn(): RunSpec => new RunSpec($text, $bold, $italic, $underline, $size, $color, $name));
    }

    /**
     * Runs a value-object constructor, moving its rejection to the path of the offending field.
     *
     * @template T of object
     *
     * @param  Closure(): T  $make
     * @return T
     */
    private function build(string $path, Closure $make): object
    {
        try {
            return $make();
        } catch (InvalidField $e) {
            throw InvalidInstructions::at("{$path}.{$e->field}", $e->reason);
        }
    }

    /**
     * @return array<mixed>
     */
    private function object(mixed $node, string $path): array
    {
        if (! is_array($node) || ($node !== [] && array_is_list($node))) {
            throw InvalidInstructions::at($path, 'must be an object');
        }

        return $node;
    }

    /**
     * @return array<mixed>
     */
    private function list(mixed $node, string $path): array
    {
        if (! is_array($node) || ! array_is_list($node)) {
            throw InvalidInstructions::at($path, 'must be a list');
        }

        return $node;
    }

    /**
     * @param  array<mixed>  $o
     * @param  list<string>  $allowed
     */
    private function knownKeys(array $o, string $path, array $allowed): void
    {
        foreach (array_keys($o) as $key) {
            if (! in_array($key, $allowed, true)) {
                throw InvalidInstructions::at($this->join($path, (string) $key), 'unknown key');
            }
        }
    }

    /**
     * @param  array<mixed>  $o
     */
    private function required(array $o, string $key, string $path): mixed
    {
        if (! array_key_exists($key, $o)) {
            throw InvalidInstructions::at($this->join($path, $key), 'is required');
        }

        return $o[$key];
    }

    /**
     * @param  array<mixed>  $o
     */
    private function reqString(array $o, string $key, string $path): string
    {
        $value = $this->required($o, $key, $path);
        if (! is_string($value)) {
            throw InvalidInstructions::at($this->join($path, $key), 'must be a string');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $o
     */
    private function reqInt(array $o, string $key, string $path): int
    {
        $value = $this->required($o, $key, $path);
        if (! is_int($value)) {
            throw InvalidInstructions::at($this->join($path, $key), 'must be an integer');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $o
     */
    private function optString(array $o, string $key, string $path): ?string
    {
        $value = $o[$key] ?? null;
        if ($value !== null && ! is_string($value)) {
            throw InvalidInstructions::at($this->join($path, $key), 'must be a string');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $o
     */
    private function optInt(array $o, string $key, string $path): ?int
    {
        $value = $o[$key] ?? null;
        if ($value !== null && ! is_int($value)) {
            throw InvalidInstructions::at($this->join($path, $key), 'must be an integer');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $o
     */
    private function optBool(array $o, string $key, string $path): ?bool
    {
        $value = $o[$key] ?? null;
        if ($value !== null && ! is_bool($value)) {
            throw InvalidInstructions::at($this->join($path, $key), 'must be a boolean');
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $o
     */
    private function optDimension(array $o, string $key, string $path): int|string|null
    {
        $value = $o[$key] ?? null;
        if ($value !== null && ! is_int($value) && ! is_string($value)) {
            throw InvalidInstructions::at($this->join($path, $key), 'must be an integer or a string');
        }

        return $value;
    }

    private function join(string $path, string $key): string
    {
        return $path === '' ? $key : "{$path}.{$key}";
    }
}
