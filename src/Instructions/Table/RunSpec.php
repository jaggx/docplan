<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

use Jaggx\DocPlan\Instructions\InvalidField;

final readonly class RunSpec
{
    public function __construct(
        public string $text,
        public ?bool $bold = null,
        public ?bool $italic = null,
        public ?bool $underline = null,
        public int|float|null $size = null,
        public ?string $color = null,
        public ?string $font = null,
    ) {
        Check::color('color', $color);
        if ($size !== null && $size <= 0) {
            throw InvalidField::of('size', 'must be > 0');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['text' => $this->text] + array_filter([
            'bold' => $this->bold,
            'italic' => $this->italic,
            'underline' => $this->underline,
            'size' => $this->size,
            'color' => $this->color,
            'font' => $this->font,
        ], static fn(mixed $v): bool => $v !== null);
    }
}
