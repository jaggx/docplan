<?php

declare(strict_types=1);

use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Rendering\MacroChars;
use Jaggx\DocPlan\Renderer;
use Jaggx\DocPlan\DocPlan;

beforeEach(function (): void {
    $this->escaping = Settings::isOutputEscapingEnabled();
    $this->chars = MacroChars::current();
});
afterEach(function (): void {
    Settings::setOutputEscapingEnabled($this->escaping);
    MacroChars::set($this->chars[0], $this->chars[1]);
});

it('restores delimiters and escaping after apply', function (): void {
    Settings::setOutputEscapingEnabled(false);

    (new Renderer())->apply(
        new TemplateProcessor(fixture('values.docx')),
        DocPlan::instructions()->escape(true)->macroChars('{{', '}}')->build(),
    );

    expect(MacroChars::current())->toBe(['${', '}']);
    expect(Settings::isOutputEscapingEnabled())->toBeFalse();
});

it('leaves escaping untouched when not set', function (): void {
    Settings::setOutputEscapingEnabled(true);

    (new Renderer())->apply(new TemplateProcessor(fixture('values.docx')), DocPlan::instructions()->build());

    expect(Settings::isOutputEscapingEnabled())->toBeTrue();
});

it('restores after a failing op', function (): void {
    Settings::setOutputEscapingEnabled(false);
    $tp = new class (fixture('values.docx')) extends TemplateProcessor {
        public function setValue($search, $replace, $limit = self::MAXIMUM_REPLACEMENTS_DEFAULT): void
        {
            throw new RuntimeException('boom');
        }
    };

    $apply = fn() => (new Renderer())->apply(
        $tp,
        DocPlan::instructions()->escape(true)->macroChars('{{', '}}')->setValue('customer', 'x')->build(),
    );

    expect($apply)->toThrow(RuntimeException::class, 'boom');
    expect(MacroChars::current())->toBe(['${', '}']);
    expect(Settings::isOutputEscapingEnabled())->toBeFalse();
});

it('does not write escaping back when no escape option was given', function (): void {
    Settings::setOutputEscapingEnabled(true);
    $tp = new class (fixture('values.docx')) extends TemplateProcessor {
        public function setValue($search, $replace, $limit = self::MAXIMUM_REPLACEMENTS_DEFAULT): void
        {
            Settings::setOutputEscapingEnabled(false);
        }
    };

    (new Renderer())->apply($tp, DocPlan::instructions()->setValue('customer', 'x')->build());

    expect(Settings::isOutputEscapingEnabled())->toBeFalse();
});
