<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

use Jaggx\DocPlan\Instructions\InvalidField;

final readonly class CellSpec
{
    private const array SIDES = ['Top', 'Left', 'Right', 'Bottom'];

    /** @var string|list<RunSpec> */
    public string|array $content;

    /**
     * @param  string|array<mixed>  $content  plain text, or a non-empty list of RunSpec
     */
    public function __construct(
        string|array $content,
        public ?string $alignment = null,
        public ?string $bgColor = null,
        public ?string $valign = null,
        public int $gridSpan = 1,
        public int $rowspan = 1,
        public ?int $borderSize = null,
        public ?string $borderColor = null,
        public ?string $borderStyle = null,
        public ?int $borderTopSize = null,
        public ?string $borderTopColor = null,
        public ?string $borderTopStyle = null,
        public ?int $borderLeftSize = null,
        public ?string $borderLeftColor = null,
        public ?string $borderLeftStyle = null,
        public ?int $borderRightSize = null,
        public ?string $borderRightColor = null,
        public ?string $borderRightStyle = null,
        public ?int $borderBottomSize = null,
        public ?string $borderBottomColor = null,
        public ?string $borderBottomStyle = null,
        public ?int $paddingTop = null,
        public ?int $paddingLeft = null,
        public ?int $paddingRight = null,
        public ?int $paddingBottom = null,
        public ?string $textDirection = null,
        public bool $noWrap = true,
    ) {
        if (is_array($content)) {
            $runs = [];
            foreach ($content as $run) {
                if (! $run instanceof RunSpec) {
                    throw InvalidField::of('content', 'must contain only runs');
                }
                $runs[] = $run;
            }
            if ($runs === [] || ! array_is_list($content)) {
                throw InvalidField::of('content', 'must be a non-empty list of runs');
            }
            $content = $runs;
        }
        $this->content = $content;

        Check::oneOf('alignment', $alignment, Check::PARAGRAPH_ALIGNMENTS);
        Check::oneOf('valign', $valign, Check::VERTICAL_ALIGNMENTS);
        Check::color('bgColor', $bgColor);
        Check::positive('gridSpan', $gridSpan);
        Check::positive('rowspan', $rowspan);

        Check::nonNegative('borderSize', $borderSize);
        Check::color('borderColor', $borderColor);
        Check::oneOf('borderStyle', $borderStyle, Check::BORDER_STYLES);
        foreach (self::SIDES as $side) {
            /** @var ?int $size */
            $size = $this->{"border{$side}Size"};
            /** @var ?string $color */
            $color = $this->{"border{$side}Color"};
            /** @var ?string $style */
            $style = $this->{"border{$side}Style"};
            Check::nonNegative("border{$side}Size", $size);
            Check::color("border{$side}Color", $color);
            Check::oneOf("border{$side}Style", $style, Check::BORDER_STYLES);
            Check::needsSize("border{$side}Color", $color, "border{$side}Size or borderSize", $size, $borderSize);
            Check::needsSize("border{$side}Style", $style, "border{$side}Size or borderSize", $size, $borderSize);
        }
        $sizes = [$borderSize, $borderTopSize, $borderLeftSize, $borderRightSize, $borderBottomSize];
        Check::needsSize('borderColor', $borderColor, 'a border size', ...$sizes);
        Check::needsSize('borderStyle', $borderStyle, 'a border size', ...$sizes);

        Check::nonNegative('paddingTop', $paddingTop);
        Check::nonNegative('paddingLeft', $paddingLeft);
        Check::nonNegative('paddingRight', $paddingRight);
        Check::nonNegative('paddingBottom', $paddingBottom);
        Check::oneOf('textDirection', $textDirection, Check::TEXT_DIRECTIONS);
    }

    /**
     * @return string|array<string, mixed>
     */
    public function toArray(): string|array
    {
        $content = is_string($this->content)
            ? $this->content
            : array_map(static fn(RunSpec $run): array => $run->toArray(), $this->content);

        // Shorthand border keys come before per-side ones: the renderer relies on this order.
        $extras = array_filter([
            'alignment' => $this->alignment,
            'bgColor' => $this->bgColor,
            'valign' => $this->valign,
            'gridSpan' => $this->gridSpan === 1 ? null : $this->gridSpan,
            'rowspan' => $this->rowspan === 1 ? null : $this->rowspan,
            'borderSize' => $this->borderSize,
            'borderColor' => $this->borderColor,
            'borderStyle' => $this->borderStyle,
            'borderTopSize' => $this->borderTopSize,
            'borderTopColor' => $this->borderTopColor,
            'borderTopStyle' => $this->borderTopStyle,
            'borderLeftSize' => $this->borderLeftSize,
            'borderLeftColor' => $this->borderLeftColor,
            'borderLeftStyle' => $this->borderLeftStyle,
            'borderRightSize' => $this->borderRightSize,
            'borderRightColor' => $this->borderRightColor,
            'borderRightStyle' => $this->borderRightStyle,
            'borderBottomSize' => $this->borderBottomSize,
            'borderBottomColor' => $this->borderBottomColor,
            'borderBottomStyle' => $this->borderBottomStyle,
            'paddingTop' => $this->paddingTop,
            'paddingLeft' => $this->paddingLeft,
            'paddingRight' => $this->paddingRight,
            'paddingBottom' => $this->paddingBottom,
            'textDirection' => $this->textDirection,
            'noWrap' => $this->noWrap ? null : false,
        ], static fn(mixed $v): bool => $v !== null);

        if ($extras === [] && is_string($content)) {
            return $content;
        }

        return ['content' => $content] + $extras;
    }
}
