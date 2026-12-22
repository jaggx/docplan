<?php

declare(strict_types=1);

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Renderer;
use Jaggx\DocPlan\DocPlan;

it('refuses to save twice', function (): void {
    $doc = (new Renderer())->apply(new TemplateProcessor(fixture('values.docx')), DocPlan::instructions()->build());
    $out = tempnam(sys_get_temp_dir(), 'xtpl');
    $dir = $doc->tempDirectory();

    $doc->saveAs($out);

    expect(is_dir($dir))->toBeFalse();
    expect(fn() => $doc->saveAs($out))->toThrow(LogicException::class, 'Document already saved');
    expect(fn() => $doc->save())->toThrow(LogicException::class, 'Document already saved');
    unlink($out);
});

it('removes its temp directory on destruct without save', function (): void {
    $doc = (new Renderer())->apply(new TemplateProcessor(fixture('values.docx')), DocPlan::instructions()->build());
    $dir = $doc->tempDirectory();
    expect(is_dir($dir))->toBeTrue();

    unset($doc);

    expect(is_dir($dir))->toBeFalse();
});

it('renders statically to a file', function (): void {
    $out = tempnam(sys_get_temp_dir(), 'xtpl');
    Renderer::render(fixture('values.docx'), DocPlan::instructions()->setValue('customer', 'Acme')->build(), $out);

    expect(Tests\Support\Docx::open($out)->text())->toContain('Customer: Acme');
    unlink($out);
});

it('throws when the output cannot be written', function (): void {
    $doc = (new Renderer())->apply(new TemplateProcessor(fixture('values.docx')), DocPlan::instructions()->build());
    $dir = $doc->tempDirectory();
    $warnings = [];
    set_error_handler(function (int $no, string $str) use (&$warnings): bool {
        if ((error_reporting() & $no) !== 0) {
            $warnings[] = $str;
        }

        return true;
    });

    try {
        expect(fn() => $doc->saveAs('/nonexistent/dir/out.docx'))
            ->toThrow(RuntimeException::class, '/nonexistent/dir/out.docx');
    } finally {
        restore_error_handler();
    }

    expect($warnings)->toBe([]);
    expect(is_dir($dir))->toBeFalse();
});

it('saves to a temporary file', function (): void {
    $doc = (new Renderer())->apply(new TemplateProcessor(fixture('values.docx')), DocPlan::instructions()->setValue('customer', 'Acme')->build());
    $dir = $doc->tempDirectory();

    $path = $doc->save();

    expect(is_file($path))->toBeTrue();
    expect(Tests\Support\Docx::open($path)->text())->toContain('Customer: Acme');
    expect(is_dir($dir))->toBeFalse();
    unlink($path);
});

it('exposes the template processor it rendered onto', function (): void {
    $tp = new TemplateProcessor(fixture('values.docx'));

    expect(new Renderer()->apply($tp, DocPlan::instructions()->build())->processor())->toBe($tp);
});
