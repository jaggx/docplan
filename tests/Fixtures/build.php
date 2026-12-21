<?php

declare(strict_types=1);

// Regenerates the committed .docx fixtures: php tests/Fixtures/build.php

use PhpOffice\PhpWord\Settings;

require __DIR__ . '/../../vendor/autoload.php';

Settings::setOutputEscapingEnabled(false);

/**
 * @param list<string> $paragraphs
 * @param list<string> $header
 * @param list<string> $footer
 */
function buildFixture(string $name, array $paragraphs, array $header = [], array $footer = []): void
{
    $word = new PhpOffice\PhpWord\PhpWord();
    $section = $word->addSection();

    foreach ($header as $line) {
        $section->addHeader()->addText($line);
    }

    foreach ($footer as $line) {
        $section->addFooter()->addText($line);
    }

    foreach ($paragraphs as $line) {
        $section->addText($line);
    }

    PhpOffice\PhpWord\IOFactory::createWriter($word, 'Word2007')->save(__DIR__ . '/' . $name);
}

buildFixture('values.docx', ['Customer: ${customer}', 'Again: ${customer}', 'Note: ${note}'], ['Header ${customer}'], ['Footer ${customer}']);
buildFixture('blocks.docx', [
    '${items}', 'Title: ${title}', '${photo}', '${summary}', '${lines}', 'Line: ${text}', '${/lines}',
    '${/items}', '${disclaimer}', 'Legal text', '${/disclaimer}', 'After',
]);
buildFixture('images.docx', ['${logo}', '${sized:50:50}']);
buildFixture('table.docx', ['Before', '${summary}', 'After']);
buildFixture('custom-delimiters.docx', ['Hello {{customer}}', '{{items}}', '{{title}}', '{{/items}}']);
buildFixture('inline-args.docx', ['${items}', 'Title: ${title}', '${photo:50:50}', '${/items}']);
