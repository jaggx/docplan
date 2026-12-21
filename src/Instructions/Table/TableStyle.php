<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

final readonly class TableStyle
{
    public function __construct(
        public ?int $borderSize = null,
        public ?string $borderColor = null,
        public ?int $width = null,
        public ?string $unit = null,
        public ?string $alignment = null,
        public ?int $cellMargin = null,
        public ?string $layout = null,
    ) {
        Check::hex('borderColor', $borderColor);
        Check::oneOf('unit', $unit, ['auto', 'pct', 'dxa']);
        Check::oneOf('alignment', $alignment, ['start', 'center', 'end']);
        Check::oneOf('layout', $layout, ['fixed', 'autofit']);
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return array_filter([
            'borderSize' => $this->borderSize,
            'borderColor' => $this->borderColor,
            'width' => $this->width,
            'unit' => $this->unit,
            'alignment' => $this->alignment,
            'cellMargin' => $this->cellMargin,
            'layout' => $this->layout,
        ], static fn(int|string|null $v): bool => $v !== null);
    }
}
