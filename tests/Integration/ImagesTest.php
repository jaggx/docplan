<?php

declare(strict_types=1);

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Builder\Image;
use Jaggx\DocPlan\Exception\InvalidInstructions;
use Jaggx\DocPlan\Renderer;
use Jaggx\DocPlan\DocPlan;

function privateTempBase(): string
{
    $base = sys_get_temp_dir() . '/xtpl-base-' . bin2hex(random_bytes(6));
    mkdir($base, 0700);

    return $base;
}

it('embeds an image', function (): void {
    $docx = render('images.docx', DocPlan::instructions()
        ->setImage('logo', Image::fromFile(fixture('pixel.png'), width: 40)));

    $media = array_filter($docx->entries(), fn(string $e): bool => preg_match('#^word/media/.*\.png$#', $e) === 1);
    expect($media)->toHaveCount(1);
    expect($docx->part())->toContain('width:40px');
});

it('falls back to inline template sizing', function (): void {
    $docx = render('images.docx', DocPlan::instructions()
        ->setImage('sized', Image::fromFile(fixture('pixel.png'))));

    expect($docx->part())->toContain('width:50px');
});

it('embeds a repeated image once', function (): void {
    $rows = array_fill(0, 30, ['title' => 'T', 'photo' => Image::fromFile(fixture('pixel.png'), width: 10)]);
    $docx = render('blocks.docx', DocPlan::instructions()->repeatBlock('items', $rows));

    $media = array_filter($docx->entries(), fn(string $e): bool => str_starts_with($e, 'word/media/'));
    expect($media)->toHaveCount(1);
    expect($docx->part())->not->toContain('${photo');
});

it('deletes temp files after save', function (): void {
    $base = tempnam(sys_get_temp_dir(), 'xtpl');
    $out = $base . '.docx';
    $rendered = (new Renderer())->apply(
        new TemplateProcessor(fixture('images.docx')),
        DocPlan::instructions()->setImage('logo', Image::fromFile(fixture('pixel.png')))->build(),
    );
    $dir = $rendered->tempDirectory();
    expect(is_dir($dir))->toBeTrue();

    $rendered->saveAs($out);
    @unlink($out);
    @unlink($base);

    expect(is_dir($dir))->toBeFalse();
});

it('deletes temp files when never saved', function (): void {
    $rendered = (new Renderer())->apply(
        new TemplateProcessor(fixture('images.docx')),
        DocPlan::instructions()->setImage('logo', Image::fromFile(fixture('pixel.png')))->build(),
    );
    $dir = $rendered->tempDirectory();
    expect(is_dir($dir))->toBeTrue();

    unset($rendered);

    expect(is_dir($dir))->toBeFalse();
});

it('deletes temp files when an op fails', function (): void {
    $base = privateTempBase();
    $created = [];
    $tp = new class (fixture('blocks.docx')) extends TemplateProcessor {
        /** @var list<string> */
        public array $seen = [];

        public function setImageValue($search, $replace, $limit = self::MAXIMUM_REPLACEMENTS_DEFAULT): void
        {
            $this->seen[] = dirname($replace['path']);
            parent::setImageValue($search, $replace, $limit);
        }

        public function cloneBlock($blockname, $clones = 1, $replace = true, $indexVariables = false, $variableReplacements = null)
        {
            throw new RuntimeException('boom');
        }
    };

    $apply = fn() => (new Renderer(tempDirectory: $base))->apply($tp, DocPlan::instructions()
        ->setImage('logo', Image::fromFile(fixture('pixel.png')))
        ->cloneBlock('items', 2)
        ->build());

    try {
        expect($apply)->toThrow(RuntimeException::class, 'boom');
        expect($tp->seen)->toHaveCount(1);
        expect(dirname($tp->seen[0]))->toBe($base);
        expect(glob($base . '/docplan-*'))->toBe([]);
    } finally {
        rmdir($base);
    }
});

it('enforces maxImageBytes before creating any temp file', function (): void {
    $base = privateTempBase();
    $apply = fn() => (new Renderer(maxImageBytes: 10, tempDirectory: $base))->apply(
        new TemplateProcessor(fixture('images.docx')),
        DocPlan::instructions()->setImage('logo', Image::fromFile(fixture('pixel.png')))->build(),
    );

    try {
        $apply();
        $this->fail('expected InvalidInstructions');
    } catch (InvalidInstructions $e) {
        expect($e->getMessage())->toContain('operations[0].src')->toContain('image exceeds 10 bytes');
    } finally {
        $empty = glob($base . '/*') === [];
        rmdir($base);
    }
    expect($empty)->toBeTrue();
});

it('creates temp files under a custom base directory', function (): void {
    $base = privateTempBase();
    $rendered = (new Renderer(tempDirectory: $base))->apply(
        new TemplateProcessor(fixture('images.docx')),
        DocPlan::instructions()->setImage('logo', Image::fromFile(fixture('pixel.png')))->build(),
    );

    expect(dirname($rendered->tempDirectory()))->toBe($base);
    expect(glob($rendered->tempDirectory() . '/*'))->toHaveCount(1);

    unset($rendered);
    expect(glob($base . '/*'))->toBe([]);
    rmdir($base);
});

it('rejects a missing base directory', function (): void {
    expect(fn() => (new Renderer(tempDirectory: '/nonexistent/xtpl'))->apply(
        new TemplateProcessor(fixture('images.docx')),
        DocPlan::instructions()->build(),
    ))->toThrow(RuntimeException::class, 'not a writable directory');
});

it('applies string height and ratio false', function (): void {
    $docx = render('images.docx', DocPlan::instructions()
        ->setImage('logo', Image::fromFile(fixture('pixel.png'), width: 40, height: '2cm', ratio: false)));

    expect($docx->part())->toContain('width:40px')->toContain('height:2cm');
});

it('skips a missing image placeholder', function (): void {
    $docx = render('images.docx', DocPlan::instructions()
        ->setImage('nope', Image::fromFile(fixture('pixel.png'))));

    expect(array_filter($docx->entries(), fn(string $e): bool => str_starts_with($e, 'word/media/')))->toBe([]);
    expect($docx->part())->toContain('${logo}');
});
