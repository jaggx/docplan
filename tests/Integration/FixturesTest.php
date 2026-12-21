<?php

declare(strict_types=1);

use PhpOffice\PhpWord\TemplateProcessor;
use Tests\Support\Docx;

it('fixtures expose their placeholders', function (): void {
    $variables = (new TemplateProcessor(fixture('values.docx')))->getVariables();

    expect(array_values($variables))->toBe(['customer', 'note'])
        ->and(Docx::open(fixture('table.docx'))->text())->toBe("Before\n\${summary}\nAfter");
});

it('keeps every placeholder unsplit in a single w:t', function (string $fixture, string $part, array $placeholders): void {
    $xpath = Docx::open(fixture($fixture))->xpath($part);

    foreach ($placeholders as $placeholder) {
        $hits = $xpath->query('//w:t[contains(., "' . $placeholder . '")]');
        expect($hits->length)->toBeGreaterThan(0, "{$placeholder} in {$fixture}:{$part}");
    }
})->with([
    'values body' => ['values.docx', 'word/document.xml', ['${customer}', '${note}']],
    'values header' => ['values.docx', 'word/header1.xml', ['${customer}']],
    'values footer' => ['values.docx', 'word/footer1.xml', ['${customer}']],
    'blocks' => ['blocks.docx', 'word/document.xml', ['${items}', '${title}', '${photo}', '${summary}', '${lines}', '${text}', '${/lines}', '${/items}', '${disclaimer}', '${/disclaimer}']],
    'images' => ['images.docx', 'word/document.xml', ['${logo}', '${sized:50:50}']],
    'table' => ['table.docx', 'word/document.xml', ['${summary}']],
    'custom delimiters' => ['custom-delimiters.docx', 'word/document.xml', ['{{customer}}', '{{items}}', '{{title}}', '{{/items}}']],
]);

it('reports clear errors for missing files and parts', function (): void {
    expect(fn() => Docx::open('/nonexistent.docx'))->toThrow(RuntimeException::class)
        ->and(fn() => Docx::open(fixture('table.docx'))->part('word/nope.xml'))->toThrow(RuntimeException::class);
});
