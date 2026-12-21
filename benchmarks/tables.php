<?php

declare(strict_types=1);

/*
 * Benchmark: N tables built from simulated database queries.
 *
 *   direct    queries interleaved with TemplateProcessor calls, then save
 *   producer  the same queries + DocPlan builder -> JSON (no PHPWord)
 *   consumer  Renderer::render() from that JSON
 *
 * Both paths build the same document (document.xml is compared byte for byte),
 * so the numbers are directly comparable.
 *
 * Usage: php benchmarks/tables.php [--tables=100] [--rows=10] [--latency-ms=2] [--runs=5]
 */

use PhpOffice\PhpWord\Element\Table as WordTable;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Builder\Table;
use Jaggx\DocPlan\Renderer;
use Jaggx\DocPlan\DocPlan;

require __DIR__ . '/../vendor/autoload.php';

$opts = getopt('', ['tables::', 'rows::', 'latency-ms::', 'runs::']);
$tables = max(1, (int) ($opts['tables'] ?? 100));
$rows = max(1, (int) ($opts['rows'] ?? 10));
$latencyUs = (int) round((float) ($opts['latency-ms'] ?? 2) * 1000);
$runs = max(1, (int) ($opts['runs'] ?? 5));

$work = sys_get_temp_dir() . '/xtpl-bench-' . bin2hex(random_bytes(4));
mkdir($work);
Settings::setTempDir($work);
register_shutdown_function(static function () use ($work): void {
    foreach (glob($work . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($work);
});

// Template: one block repeated once per table.
$word = new PhpWord();
$section = $word->addSection();
foreach (['Report', '${sections}', 'Section: ${title}', '${summary}', '${/sections}', 'End'] as $paragraph) {
    $section->addText($paragraph);
}
$template = $work . '/template.docx';
IOFactory::createWriter($word, 'Word2007')->save($template);

/**
 * Simulated query: one round trip (latency) returning the rows of one table.
 *
 * @return list<array{item: string, qty: string, price: string}>
 */
function fetchRows(int $table, int $rows, int $latencyUs): array
{
    if ($latencyUs > 0) {
        usleep($latencyUs);
    }

    $out = [];
    for ($r = 1; $r <= $rows; $r++) {
        $out[] = ['item' => "Item {$table}.{$r}", 'qty' => (string) $r, 'price' => sprintf('€ %.2f', $table * 1.5 + $r)];
    }

    return $out;
}

const COLUMNS = [3000, 1500, 2000];
const HEADER = ['Item', 'Qty', 'Price'];

function direct(string $template, string $out, int $tables, int $rows, int $latencyUs): void
{
    $tp = new TemplateProcessor($template);
    $tp->cloneBlock('sections', $tables, true, true);

    for ($i = 1; $i <= $tables; $i++) {
        $data = fetchRows($i, $rows, $latencyUs);
        $tp->setValue("title#{$i}", "Section {$i}");

        // Same mapping the library's TableFactory uses, so both documents are identical.
        $table = new WordTable('Grid Table 4');
        foreach (array_merge([HEADER], array_map('array_values', $data)) as $index => $cells) {
            $table->addRow(null, ['tblHeader' => $index === 0]);
            foreach ($cells as $c => $text) {
                $table->addCell(COLUMNS[$c], [])->addTextRun(['numStyle' => ''])->addText($text, []);
            }
        }
        $tp->setComplexBlock("summary#{$i}", $table);
    }

    $tp->saveAs($out);
}

function produce(int $tables, int $rows, int $latencyUs): string
{
    $sections = [];
    for ($i = 1; $i <= $tables; $i++) {
        $data = fetchRows($i, $rows, $latencyUs);
        $table = Table::make()->style('Grid Table 4')->columns(...COLUMNS)->header(HEADER);
        foreach ($data as $row) {
            $table->row(array_values($row));
        }
        $sections[] = ['title' => "Section {$i}", 'summary' => $table];
    }

    return DocPlan::instructions()->repeatBlock('sections', $sections)->toJson();
}

/** @param callable(): mixed $fn */
function timed(callable $fn): float
{
    $start = hrtime(true);
    $fn();

    return (hrtime(true) - $start) / 1e6;
}

/** @param list<float> $values */
function median(array $values): float
{
    sort($values);
    $n = count($values);

    return $n % 2 === 1 ? $values[intdiv($n, 2)] : ($values[$n / 2 - 1] + $values[$n / 2]) / 2;
}

function documentXml(string $docx): string
{
    $zip = new ZipArchive();
    $zip->open($docx);
    $xml = (string) $zip->getFromName('word/document.xml');
    $zip->close();

    return $xml;
}

// Warm-up (autoload, opcache) and equivalence check.
direct($template, $work . '/direct.docx', $tables, $rows, 0);
$json = produce($tables, $rows, 0);
Renderer::render($template, $json, $work . '/library.docx', null, $work);
$same = documentXml($work . '/direct.docx') === documentXml($work . '/library.docx');
$tableCount = substr_count(documentXml($work . '/library.docx'), '<w:tbl>');

$t = ['direct' => [], 'producer' => [], 'consumer' => []];
for ($run = 0; $run < $runs; $run++) {
    $t['direct'][] = timed(static fn() => direct($template, $work . '/direct.docx', $tables, $rows, $latencyUs));
    $t['producer'][] = timed(static function () use (&$json, $tables, $rows, $latencyUs): void {
        $json = produce($tables, $rows, $latencyUs);
    });
    $t['consumer'][] = timed(static fn() => Renderer::render($template, $json, $work . '/library.docx', null, $work));
}

$direct = median($t['direct']);
$producer = median($t['producer']);
$consumer = median($t['consumer']);
$queries = $tables * $latencyUs / 1000;

printf("%d tables x %d rows, %.1f ms simulated latency per query (%d queries = %.0f ms), %d runs, median\n", $tables, $rows, $latencyUs / 1000, $tables, $queries, $runs);
printf("output: %d tables, document.xml identical: %s, JSON size: %s KB\n\n", $tableCount, $same ? 'yes' : 'NO', number_format(strlen($json) / 1024, 1));
printf("  %-34s %9.1f ms\n", 'direct (queries + PHPWord)', $direct);
printf("  %-34s %9.1f ms\n", 'producer (queries + JSON)', $producer);
printf("  %-34s %9.1f ms\n", 'consumer (JSON -> docx)', $consumer);
printf("  %-34s %9.1f ms  (%+.1f%% vs direct)\n", 'library end to end', $producer + $consumer, ($producer + $consumer - $direct) / $direct * 100);
printf("  %-34s %9.1f ms  (%.1f%% of direct)\n", 'time in the querying process', $producer, $producer / $direct * 100);
printf("  %-34s %9.1f ms  (%.1f%% faster than direct)\n", 'saved when the JSON is ready', $direct - $consumer, ($direct - $consumer) / $direct * 100);
