<?php

declare(strict_types=1);

use PhpOffice\PhpWord\Settings;
use Jaggx\DocPlan\DocPlan;
use Tests\Support\Docx;

function partMatching(Docx $docx, string $pattern): string
{
    foreach ($docx->entries() as $entry) {
        if (preg_match($pattern, $entry) === 1) {
            return $entry;
        }
    }

    throw new RuntimeException("No part matches {$pattern}");
}

beforeEach(fn() => $this->escaping = Settings::isOutputEscapingEnabled());
afterEach(fn() => Settings::setOutputEscapingEnabled($this->escaping));

it('replaces in body, header and footer', function (): void {
    $docx = render('values.docx', DocPlan::instructions()->setValue('customer', 'Acme'));

    expect($docx->text())->toContain('Customer: Acme');
    expect($docx->text(partMatching($docx, '#^word/header\d*\.xml$#')))->toContain('Header Acme');
    expect($docx->text(partMatching($docx, '#^word/footer\d*\.xml$#')))->toContain('Footer Acme');
});

it('honours limit', function (): void {
    $docx = render('values.docx', DocPlan::instructions()->setValue('customer', 'Acme', limit: 1));

    expect($docx->text())->toContain('Customer: Acme')->toContain('Again: ${customer}');
});

it('keeps unicode and turns newlines into breaks', function (): void {
    $docx = render('values.docx', DocPlan::instructions()->setValue('note', "Città\nMilano"));

    expect($docx->xpath()->query('//w:br')->length)->toBeGreaterThanOrEqual(1);
    expect($docx->text())->toContain('Città')->toContain('Milano');
});

it('escapes when asked', function (): void {
    $docx = render('values.docx', DocPlan::instructions()->escape(true)->setValue('note', 'Tom & Jerry <Ltd>'));

    expect($docx->text())->toContain('Note: Tom & Jerry <Ltd>');
});

it('skips missing placeholders', function (): void {
    $before = render('values.docx', DocPlan::instructions())->text();
    $after = render('values.docx', DocPlan::instructions()->setValue('nope', 'x'))->text();

    expect($after)->toBe($before);
});

it('casts scalars to strings', function (mixed $value, string $expected): void {
    $docx = render('values.docx', DocPlan::instructions()->setValue('note', $value));

    expect($docx->text())->toContain("Note: {$expected}")->not->toContain('${note}');
})->with([
    'zero' => [0, '0'],
    'true' => [true, '1'],
    'float' => [1.5, '1.5'],
    'null' => [null, ''],
]);
