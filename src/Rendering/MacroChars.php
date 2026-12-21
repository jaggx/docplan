<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering;

use PhpOffice\PhpWord\TemplateProcessor;

/**
 * Access to TemplateProcessor's protected static macro delimiters. Never instantiated.
 *
 * @internal
 */
abstract class MacroChars extends TemplateProcessor
{
    /**
     * @return array{0: string, 1: string}
     */
    public static function current(): array
    {
        /** @var string $opening */
        $opening = self::$macroOpeningChars;
        /** @var string $closing */
        $closing = self::$macroClosingChars;

        return [$opening, $closing];
    }

    public static function set(string $opening, string $closing): void
    {
        self::$macroOpeningChars = $opening;
        self::$macroClosingChars = $closing;
    }
}
