<?php

declare(strict_types=1);

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\DocPlan;
use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Operation\Operation;
use Jaggx\DocPlan\Instructions\Options;
use Jaggx\DocPlan\Renderer;
use Tests\Support\Docx;

it('applies instructions given as an array', function (): void {
    $array = DocPlan::instructions()->setValue('customer', 'Acme')->build()->toArray();
    $out = tempnam(sys_get_temp_dir(), 'xtpl');

    new Renderer()->apply(new TemplateProcessor(fixture('values.docx')), $array)->saveAs($out);

    expect(Docx::open($out)->text())->toContain('Customer: Acme');
    unlink($out);
});

it('rejects an operation it cannot render', function (): void {
    $unknown = new class implements Operation {
        public function toArray(): array
        {
            return ['op' => 'unknown'];
        }
    };

    expect(fn() => new Renderer()->apply(
        new TemplateProcessor(fixture('values.docx')),
        new Instructions(new Options(), [$unknown]),
    ))->toThrow(LogicException::class, 'Unknown operation');
});
