<?php

declare(strict_types=1);

use PhpOffice\PhpWord\Element\Table as WordTable;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Builder\Image;
use Jaggx\DocPlan\Builder\Table;
use Jaggx\DocPlan\Renderer;
use Jaggx\DocPlan\DocPlan;
use Tests\Support\Docx;

/**
 * @return list<string>
 */
function mediaEntries(Docx $docx): array
{
    $media = array_values(array_filter(
        $docx->entries(),
        static fn(string $entry): bool => str_starts_with($entry, 'word/media/'),
    ));
    sort($media);

    return $media;
}

it('matches direct TemplateProcessor calls', function (): void {
    $png = fixture('pixel.png');
    $base = tempnam(sys_get_temp_dir(), 'xtpl-rt');
    expect($base)->not->toBeFalse();
    $outA = $base . '-a.docx';
    $outB = $base . '-b.docx';
    $previousEscaping = Settings::isOutputEscapingEnabled();

    try {
        // Path A: producer -> JSON -> consumer.
        $json = DocPlan::instructions()
            ->escape(true)
            ->repeatBlock('items', [
                [
                    'title' => 'A & B',
                    'photo' => Image::fromFile($png, width: 20),
                    'summary' => Table::make()->style('Grid Table 4')->columns(3000, 2000)
                        ->header(['Item', 'Qty'])->row(['Tom & Jerry', '2']),
                    'lines' => [['text' => 'x']],
                ],
                [
                    'title' => 'C',
                    'photo' => null,
                    'summary' => Table::make()->row(['Solo']),
                    'lines' => [],
                ],
            ])
            ->deleteBlock('disclaimer')
            ->toJson();
        Renderer::render(fixture('blocks.docx'), $json, $outA);

        // Path B: the same calls written by hand against PHPWord, in the builder's emission order.
        Settings::setOutputEscapingEnabled(true);
        $tp = new TemplateProcessor(fixture('blocks.docx'));
        $tp->cloneBlock('items', 2, true, true);

        $tp->setValue('title#1', 'A & B');
        $tp->setImageValue('photo#1', ['path' => $png, 'width' => '20']);
        $first = new WordTable('Grid Table 4');
        $first->addRow(null, ['tblHeader' => true]);
        foreach (['Item' => 3000, 'Qty' => 2000] as $text => $width) {
            $first->addCell($width, [])->addTextRun(['numStyle' => ''])->addText($text, []);
        }
        $first->addRow(null, ['tblHeader' => false]);
        foreach (['Tom & Jerry' => 3000, '2' => 2000] as $text => $width) {
            $first->addCell($width, [])->addTextRun(['numStyle' => ''])->addText((string) $text, []);
        }
        $tp->setComplexBlock('summary#1', $first);
        $tp->cloneBlock('lines#1', 1, true, true);
        $tp->setValue('text#1#1', 'x');

        $tp->setValue('title#2', 'C');
        $tp->setValue('photo#2', '');
        $second = new WordTable();
        $second->addRow(null, ['tblHeader' => false]);
        $second->addCell(null, [])->addTextRun(['numStyle' => ''])->addText('Solo', []);
        $tp->setComplexBlock('summary#2', $second);
        $tp->cloneBlock('lines#2', 0, true, true);

        // PHPWord's own deleteBlock() corrupts document.xml; DocPlan runs it as a zero-count clone.
        $tp->cloneBlock('disclaimer', 0, true, true);
        $tp->saveAs($outB);
        $a = Docx::open($outA);
        $b = Docx::open($outB);
    } finally {
        Settings::setOutputEscapingEnabled($previousEscaping);
        foreach ([$base, $outA, $outB] as $file) {
            @unlink($file);
        }
    }

    expect($a->part('word/document.xml'))->toBe($b->part('word/document.xml'))
        ->and($a->part('word/_rels/document.xml.rels'))->toBe($b->part('word/_rels/document.xml.rels'))
        ->and(mediaEntries($a))->toBe(mediaEntries($b))->not->toBeEmpty()
        ->and($a->part('[Content_Types].xml'))->toBe($b->part('[Content_Types].xml'));
});
