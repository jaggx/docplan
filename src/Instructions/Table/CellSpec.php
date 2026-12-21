<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

use Jaggx\DocPlan\Instructions\InvalidField;

final readonly class CellSpec
{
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
        public int $colspan = 1,
        public int $rowspan = 1,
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

        Check::oneOf('alignment', $alignment, ['start', 'center', 'end', 'both']);
        Check::oneOf('valign', $valign, ['top', 'center', 'bottom']);
        Check::hex('bgColor', $bgColor);
        Check::positive('colspan', $colspan);
        Check::positive('rowspan', $rowspan);
    }

    /**
     * @return string|array<string, mixed>
     */
    public function toArray(): string|array
    {
        $content = is_string($this->content)
            ? $this->content
            : array_map(static fn(RunSpec $run): array => $run->toArray(), $this->content);

        $extras = array_filter([
            'alignment' => $this->alignment,
            'bgColor' => $this->bgColor,
            'valign' => $this->valign,
            'colspan' => $this->colspan === 1 ? null : $this->colspan,
            'rowspan' => $this->rowspan === 1 ? null : $this->rowspan,
        ], static fn(mixed $v): bool => $v !== null);

        if ($extras === [] && is_string($content)) {
            return $content;
        }

        return ['content' => $content] + $extras;
    }
}
