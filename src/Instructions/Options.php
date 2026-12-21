<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions;

final readonly class Options
{
    public function __construct(
        public ?string $macroOpening = null,
        public ?string $macroClosing = null,
        public ?bool $escape = null,
    ) {
        if ($macroOpening === '') {
            throw InvalidField::of('macroOpening', 'must not be empty');
        }
        if ($macroClosing === '') {
            throw InvalidField::of('macroClosing', 'must not be empty');
        }
    }

    /**
     * @return array<string, bool|string>
     */
    public function toArray(): array
    {
        return array_filter([
            'macroOpening' => $this->macroOpening,
            'macroClosing' => $this->macroClosing,
            'escape' => $this->escape,
        ], static fn(bool|string|null $v): bool => $v !== null);
    }
}
