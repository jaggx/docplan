<?php

declare(strict_types=1);

use Jaggx\DocPlan\DocPlan;

it('clones with indexed variables', function (): void {
    $docx = render('blocks.docx', DocPlan::instructions()
        ->cloneBlock('items', 2)
        ->setValue('title#1', 'A')
        ->setValue('title#2', 'B'));

    expect($docx->text())->toMatch('/Title: A.*Title: B/s')->not->toContain('${items}');
});

it('removes a block cloned zero times', function (): void {
    $docx = render('blocks.docx', DocPlan::instructions()->cloneBlock('items', 0));

    expect($docx->text())->not->toContain('Title:')->not->toContain('${items}')->toContain('Legal text');
});

it('deletes a block', function (): void {
    $docx = render('blocks.docx', DocPlan::instructions()->deleteBlock('disclaimer'));

    expect($docx->text())->not->toContain('Legal text')->toContain('After');
});

it('deletes a block whose paragraphs carry properties', function (): void {
    $docx = render('blocks.docx', DocPlan::instructions()->deleteBlock('disclaimer')->deleteBlock('items'));

    expect($docx->text())->not->toContain('Legal text')->not->toContain('Title:')->toContain('After');
});

it('runs a nested repeatBlock', function (): void {
    $docx = render('blocks.docx', DocPlan::instructions()->repeatBlock('items', [
        ['lines' => [['text' => 'x'], ['text' => 'y']]],
        ['lines' => []],
    ]));
    $text = $docx->text();

    expect($text)->toMatch('/Line: x.*Line: y/s')->not->toContain('${lines')->not->toContain('${/lines');
    expect(substr_count($text, 'Line:'))->toBe(2);
});

it('supports custom delimiters', function (): void {
    $docx = render('custom-delimiters.docx', DocPlan::instructions()
        ->macroChars('{{', '}}')
        ->setValue('customer', 'Acme')
        ->repeatBlock('items', [['title' => 'A'], ['title' => 'B']]));

    expect($docx->text())->toContain('Hello Acme')->toMatch('/A.*B/s')->not->toContain('{{');
});

it('clears inline-args placeholders for rows missing an image', function (): void {
    $docx = render('inline-args.docx', DocPlan::instructions()->repeatBlock('items', [
        ['title' => 'A', 'photo' => Jaggx\DocPlan\Builder\Image::fromFile(fixture('pixel.png'))],
        ['title' => 'B'],
    ]));

    expect($docx->part())->not->toContain('${photo')->toContain('width:50px');
    expect(array_filter($docx->entries(), fn(string $e): bool => str_starts_with($e, 'word/media/')))->toHaveCount(1);
});

it('clears inline-args placeholders for explicit null values', function (): void {
    $docx = render('inline-args.docx', DocPlan::instructions()->repeatBlock('items', [
        ['title' => 'A', 'photo' => null],
        ['title' => 'B', 'photo' => null],
    ]));

    expect($docx->part())->not->toContain('${photo');
});

it('clears inline-args placeholders for a plain null setValue', function (): void {
    $docx = render('inline-args.docx', DocPlan::instructions()->setValue('photo', null));

    expect($docx->part())->not->toContain('${photo:50:50}');
});
