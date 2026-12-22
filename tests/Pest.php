<?php

declare(strict_types=1);

// Pest 4 ships a global fixture(string $file): string helper that resolves to
// an absolute path inside tests/Fixtures, so none is defined here.

use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Builder\InstructionsBuilder;
use Jaggx\DocPlan\Instructions\Image\ImageData;
use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Instructions\Operation\CloneBlock;
use Jaggx\DocPlan\Instructions\Operation\DeleteBlock;
use Jaggx\DocPlan\Instructions\Operation\SetImage;
use Jaggx\DocPlan\Instructions\Operation\SetTable;
use Jaggx\DocPlan\Instructions\Operation\SetValue;
use Jaggx\DocPlan\Instructions\Options;
use Jaggx\DocPlan\Instructions\Table\CellSpec;
use Jaggx\DocPlan\Instructions\Table\RowSpec;
use Jaggx\DocPlan\Instructions\Table\RunSpec;
use Jaggx\DocPlan\Instructions\Table\TableSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;
use Jaggx\DocPlan\Renderer;
use Tests\Support\Docx;

/*
 * PHPWord copies each image to Settings::getTempDir() under a name built only
 * from the relationship id (e.g. image_rId7_document.png) before zipping it.
 * Parallel workers sharing one temp dir would overwrite and unlink each
 * other's copies, so each process gets a private PHPWord temp dir: the
 * paratest worker token plus the pid (unique even across simultaneous runs).
 * TemplateProcessor reads the setting at construction, so it must be set here,
 * before any test builds one.
 */
(static function (): void {
    $token = getenv('TEST_TOKEN');
    $dir = sys_get_temp_dir() . '/xtpl-phpword-' . ($token === false ? '0' : $token) . '-' . getmypid();

    if (! is_dir($dir) && ! mkdir($dir, 0o777, true) && ! is_dir($dir)) {
        throw new RuntimeException("Cannot create PHPWord temp dir {$dir}");
    }

    Settings::setTempDir($dir);

    register_shutdown_function(static function () use ($dir): void {
        foreach (glob($dir . '/*') ?: [] as $file) {
            @unlink($file);
        }

        @rmdir($dir);
    });
})();

/**
 * One of each op, with the literal values of SPEC section 3.2.
 */
function exampleInstructions(): Instructions
{
    $png = ImageData::fromBytes("\x89PNG\r\n\x1a\n" . 'example-pixels');

    return new Instructions(
        new Options('${', '}', true),
        [
            new SetValue('customer', "Acme & Co.\nMilan", 1),
            new SetImage('logo', $png, 120, '3cm', true),
            new CloneBlock('items', 3),
            new DeleteBlock('disclaimer'),
            new SetTable('summary', new TableSpec('Grid Table 4', [3000, 2000, 2000], [
                new RowSpec([new CellSpec('Item'), new CellSpec('Qty'), new CellSpec('Price')], 400, true),
                new RowSpec([
                    new CellSpec('Widget'),
                    new CellSpec('2', 'end'),
                    new CellSpec([new RunSpec('€ 10', true, color: 'C00000')], bgColor: 'F2F2F2'),
                ]),
            ])),
            new SetTable('styled', new TableSpec(
                new TableStyle(
                    borderSize: 4,
                    borderColor: '000000',
                    cellMargin: 80,
                    borderTopSize: 12,
                    borderInsideHColor: 'CCCCCC',
                    cellMarginLeft: 120,
                    cellSpacing: 20,
                    indent: 240,
                    bidiVisual: true,
                ),
                [2000, 2000],
                [
                    new RowSpec([
                        new CellSpec('Total', borderBottomSize: 12, borderBottomStyle: 'double', paddingTop: 50, textDirection: 'btLr', noWrap: false),
                        new CellSpec('€ 10', 'end'),
                    ], 400, cantSplit: true, exactHeight: true),
                ],
            )),
        ],
    );
}

/**
 * Applies instructions to a fresh TemplateProcessor over a fixture and opens the saved result.
 *
 * @param InstructionsBuilder|array<string, mixed>|string $instructions
 */
function render(string $fixture, InstructionsBuilder|array|string $instructions, ?Renderer $renderer = null): Docx
{
    static $registered = false;
    static $files = [];

    if (! $registered) {
        register_shutdown_function(static function () use (&$files): void {
            foreach ($files as $file) {
                @unlink($file);
            }
        });
        $registered = true;
    }

    $base = tempnam(sys_get_temp_dir(), 'xtpl');
    if ($base === false) {
        throw new RuntimeException('Cannot create a temporary file');
    }
    $out = $base . '.docx';
    $files[] = $base;
    $files[] = $out;

    $payload = $instructions instanceof InstructionsBuilder ? $instructions->build() : $instructions;
    ($renderer ?? new Renderer())
        ->apply(new TemplateProcessor(fixture($fixture)), $payload)
        ->saveAs($out);

    return Docx::open($out);
}
