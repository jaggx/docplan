<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

final readonly class TableStyle
{
    private const array SIDES = ['Top', 'Left', 'Right', 'Bottom', 'InsideH', 'InsideV'];

    public function __construct(
        public ?int $borderSize = null,
        public ?string $borderColor = null,
        public ?int $width = null,
        public ?string $unit = null,
        public ?string $alignment = null,
        public ?int $cellMargin = null,
        public ?string $layout = null,
        public ?int $borderTopSize = null,
        public ?string $borderTopColor = null,
        public ?int $borderLeftSize = null,
        public ?string $borderLeftColor = null,
        public ?int $borderRightSize = null,
        public ?string $borderRightColor = null,
        public ?int $borderBottomSize = null,
        public ?string $borderBottomColor = null,
        public ?int $borderInsideHSize = null,
        public ?string $borderInsideHColor = null,
        public ?int $borderInsideVSize = null,
        public ?string $borderInsideVColor = null,
        public ?int $cellMarginTop = null,
        public ?int $cellMarginLeft = null,
        public ?int $cellMarginRight = null,
        public ?int $cellMarginBottom = null,
        public ?int $cellSpacing = null,
        public ?int $indent = null,
        public ?bool $bidiVisual = null,
    ) {
        Check::nonNegative('borderSize', $borderSize);
        Check::color('borderColor', $borderColor);
        Check::nonNegative('width', $width);
        Check::oneOf('unit', $unit, Check::TABLE_WIDTH_UNITS);
        Check::oneOf('alignment', $alignment, Check::TABLE_ALIGNMENTS);
        Check::nonNegative('cellMargin', $cellMargin);
        Check::oneOf('layout', $layout, Check::TABLE_LAYOUTS);

        foreach (self::SIDES as $side) {
            /** @var ?int $size */
            $size = $this->{"border{$side}Size"};
            /** @var ?string $color */
            $color = $this->{"border{$side}Color"};
            Check::nonNegative("border{$side}Size", $size);
            Check::color("border{$side}Color", $color);
            Check::needsSize("border{$side}Color", $color, "border{$side}Size or borderSize", $size, $borderSize);
        }

        Check::nonNegative('cellMarginTop', $cellMarginTop);
        Check::nonNegative('cellMarginLeft', $cellMarginLeft);
        Check::nonNegative('cellMarginRight', $cellMarginRight);
        Check::nonNegative('cellMarginBottom', $cellMarginBottom);
        Check::nonNegative('cellSpacing', $cellSpacing);
        Check::nonNegative('indent', $indent);
    }

    /**
     * Shorthand keys come before per-side keys: PHPWord applies a style array key by key,
     * so this order is what lets a per-side value override its shorthand.
     *
     * @return array<string, int|string|bool>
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
            'borderTopSize' => $this->borderTopSize,
            'borderTopColor' => $this->borderTopColor,
            'borderLeftSize' => $this->borderLeftSize,
            'borderLeftColor' => $this->borderLeftColor,
            'borderRightSize' => $this->borderRightSize,
            'borderRightColor' => $this->borderRightColor,
            'borderBottomSize' => $this->borderBottomSize,
            'borderBottomColor' => $this->borderBottomColor,
            'borderInsideHSize' => $this->borderInsideHSize,
            'borderInsideHColor' => $this->borderInsideHColor,
            'borderInsideVSize' => $this->borderInsideVSize,
            'borderInsideVColor' => $this->borderInsideVColor,
            'cellMarginTop' => $this->cellMarginTop,
            'cellMarginLeft' => $this->cellMarginLeft,
            'cellMarginRight' => $this->cellMarginRight,
            'cellMarginBottom' => $this->cellMarginBottom,
            'cellSpacing' => $this->cellSpacing,
            'indent' => $this->indent,
            'bidiVisual' => $this->bidiVisual,
        ], static fn(int|string|bool|null $v): bool => $v !== null);
    }
}
