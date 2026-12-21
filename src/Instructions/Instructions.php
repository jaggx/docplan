<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions;

use JsonException;
use Jaggx\DocPlan\Exception\InvalidInstructions;
use Jaggx\DocPlan\Instructions\Operation\Operation;

final readonly class Instructions
{
    public const int VERSION = 1;

    /** @var list<Operation> */
    public array $operations;

    /**
     * @param  array<mixed>  $operations  list of Operation
     */
    public function __construct(
        public Options $options,
        array $operations,
    ) {
        $list = [];
        foreach ($operations as $operation) {
            if (! $operation instanceof Operation) {
                throw InvalidField::of('operations', 'must contain only operations');
            }
            $list[] = $operation;
        }
        $this->operations = $list;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $options = $this->options->toArray();

        return ['version' => self::VERSION]
            + ($options === [] ? [] : ['options' => $options])
            + ['operations' => array_map(static fn(Operation $o): array => $o->toArray(), $this->operations)];
    }

    public function toJson(int $flags = 0): string
    {
        return json_encode(
            $this->toArray(),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | $flags,
        );
    }

    /**
     * @param  array<mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return (new Parser())->parse($data);
    }

    public static function fromJson(string $json): self
    {
        try {
            $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw InvalidInstructions::at('$', $e->getMessage());
        }

        if (! is_array($data) || ($data !== [] && array_is_list($data))) {
            throw InvalidInstructions::at('$', 'must be an object');
        }

        return self::fromArray($data);
    }
}
