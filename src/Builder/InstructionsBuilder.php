<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Builder;

use InvalidArgumentException;
use Throwable;
use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Operation\CloneBlock;
use Jaggx\DocPlan\Instructions\Operation\DeleteBlock;
use Jaggx\DocPlan\Instructions\Operation\Operation;
use Jaggx\DocPlan\Instructions\Operation\SetImage;
use Jaggx\DocPlan\Instructions\Operation\SetTable;
use Jaggx\DocPlan\Instructions\Operation\SetValue;
use Jaggx\DocPlan\Instructions\Options;
use Jaggx\DocPlan\Instructions\Table\TableSpec;

final class InstructionsBuilder
{
    private Options $options;

    /** @var list<Operation> */
    private array $operations = [];

    public function __construct()
    {
        $this->options = new Options();
    }

    public function macroChars(string $opening, string $closing): self
    {
        $this->options = new Options($opening, $closing, $this->options->escape);

        return $this;
    }

    public function escape(bool $escape): self
    {
        $this->options = new Options($this->options->macroOpening, $this->options->macroClosing, $escape);

        return $this;
    }

    public function setValue(string $name, string|int|float|bool|null $value, ?int $limit = null): self
    {
        $this->operations[] = new SetValue($name, $value, $limit);

        return $this;
    }

    public function setImage(string $name, Image $image, ?int $limit = null): self
    {
        $this->operations[] = new SetImage($name, $image->data, $image->width, $image->height, $image->ratio, $limit);

        return $this;
    }

    public function table(string $name, Table|TableSpec $table): self
    {
        $this->operations[] = new SetTable($name, $table instanceof Table ? $table->build() : $table);

        return $this;
    }

    public function cloneBlock(string $name, int $count): self
    {
        $this->operations[] = new CloneBlock($name, $count);

        return $this;
    }

    public function deleteBlock(string $name): self
    {
        $this->operations[] = new DeleteBlock($name);

        return $this;
    }

    /**
     * Clones block `$name` once per row and fills each row's values on the
     * `key#i` placeholders. A list value under a key is a nested block (one
     * level), filled on `key#i#j`. Every key seen in any row is filled in
     * every row: missing values become null, and a missing or null nested
     * block is removed.
     *
     * @param  array<mixed>  $rows  list of rows keyed by placeholder name
     */
    public function repeatBlock(string $name, array $rows): self
    {
        $snapshot = $this->operations;

        try {
            return $this->doRepeatBlock($name, $rows);
        } catch (Throwable $e) {
            $this->operations = $snapshot;

            throw $e;
        }
    }

    /**
     * @param  array<mixed>  $rows
     */
    private function doRepeatBlock(string $name, array $rows): self
    {
        $rows = self::rows($rows, 'rows');
        $this->cloneBlock($name, count($rows));

        $keys = [];
        $blockKeys = [];
        foreach ($rows as $row) {
            foreach ($row as $key => $value) {
                $keys[$key] = true;
                if (is_array($value) && array_is_list($value)) {
                    $blockKeys[$key] = true;
                }
            }
        }

        $nestedKeys = [];
        foreach ($rows as $index => $row) {
            foreach ($row as $key => $value) {
                if (! isset($blockKeys[$key]) || $value === null) {
                    continue;
                }
                if (! is_array($value) || ! array_is_list($value)) {
                    throw new InvalidArgumentException("rows[{$index}].{$key}: block key must hold a list of rows or null");
                }
                foreach (self::rows($value, "rows[{$index}].{$key}") as $nested) {
                    foreach (array_keys($nested) as $nestedKey) {
                        $nestedKeys[$key][$nestedKey] = true;
                    }
                }
            }
        }

        foreach ($rows as $index => $row) {
            $i = $index + 1;
            foreach (array_keys($keys) as $key) {
                $value = $row[$key] ?? null;

                if (! isset($blockKeys[$key])) {
                    $this->fill("{$key}#{$i}", $value, "rows[{$index}].{$key}");

                    continue;
                }

                if ($value === null) {
                    $this->cloneBlock("{$key}#{$i}", 0);

                    continue;
                }

                $nestedRows = self::rows(self::list($value, "rows[{$index}].{$key}"), "rows[{$index}].{$key}");
                $this->cloneBlock("{$key}#{$i}", count($nestedRows));
                foreach ($nestedRows as $nestedIndex => $nested) {
                    foreach (array_keys($nestedKeys[$key] ?? []) as $nestedKey) {
                        $this->fill(
                            "{$nestedKey}#{$i}#" . ($nestedIndex + 1),
                            $nested[$nestedKey] ?? null,
                            "rows[{$index}].{$key}[{$nestedIndex}].{$nestedKey}",
                            nested: true,
                        );
                    }
                }
            }
        }

        return $this;
    }

    public function build(): Instructions
    {
        return new Instructions($this->options, $this->operations);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->build()->toArray();
    }

    public function toJson(int $flags = 0): string
    {
        return $this->build()->toJson($flags);
    }

    private function fill(string $name, mixed $value, string $path, bool $nested = false): void
    {
        match (true) {
            $value === null || is_scalar($value) => $this->setValue($name, $value),
            $value instanceof Image => $this->setImage($name, $value),
            $value instanceof Table, $value instanceof TableSpec => $this->table($name, $value),
            is_array($value) && array_is_list($value) && $nested => throw new InvalidArgumentException("{$path}: nesting deeper than one level is not supported"),
            default => throw new InvalidArgumentException("{$path}: unsupported value type"),
        };
    }

    /**
     * @return array<mixed>
     */
    private static function list(mixed $value, string $path): array
    {
        if (! is_array($value) || ! array_is_list($value)) {
            throw new InvalidArgumentException("{$path}: block key must hold a list of rows or null");
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $rows
     * @return list<array<string, mixed>>
     */
    private static function rows(array $rows, string $path): array
    {
        if (! array_is_list($rows)) {
            throw new InvalidArgumentException("{$path}: must be a list of rows");
        }

        $result = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                throw new InvalidArgumentException("{$path}[{$index}]: must be an array");
            }
            $typed = [];
            foreach ($row as $key => $value) {
                if (! is_string($key)) {
                    throw new InvalidArgumentException("{$path}[{$index}]: keys must be strings");
                }
                $typed[$key] = $value;
            }
            $result[] = $typed;
        }

        return $result;
    }
}
