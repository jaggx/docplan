<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering;

use PhpOffice\PhpWord\Settings;
use Jaggx\DocPlan\Instructions\Options;

/**
 * Snapshot of the PHPWord process-wide settings that instructions may override.
 * Only the settings that apply() actually changed are written back by restore().
 *
 * @internal
 */
final class GlobalState
{
    private bool $macroCharsChanged = false;

    private bool $escapingChanged = false;

    /**
     * @param  array{0: string, 1: string}  $macroChars
     */
    private function __construct(
        private readonly array $macroChars,
        private readonly bool $escaping,
    ) {}

    public static function capture(): self
    {
        return new self(MacroChars::current(), Settings::isOutputEscapingEnabled());
    }

    public function apply(Options $options): void
    {
        if ($options->macroOpening !== null || $options->macroClosing !== null) {
            [$opening, $closing] = MacroChars::current();
            $this->macroCharsChanged = true;
            MacroChars::set($options->macroOpening ?? $opening, $options->macroClosing ?? $closing);
        }
        if ($options->escape !== null) {
            $this->escapingChanged = true;
            Settings::setOutputEscapingEnabled($options->escape);
        }
    }

    public function restore(): void
    {
        if ($this->macroCharsChanged) {
            MacroChars::set($this->macroChars[0], $this->macroChars[1]);
        }
        if ($this->escapingChanged) {
            Settings::setOutputEscapingEnabled($this->escaping);
        }
    }
}
