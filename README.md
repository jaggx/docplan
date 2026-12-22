# DocPlan

[![CI](https://github.com/jaggx/docplan/actions/workflows/ci.yml/badge.svg)](https://github.com/jaggx/docplan/actions/workflows/ci.yml)
[![Coverage](https://coveralls.io/repos/github/jaggx/docplan/badge.svg?branch=main)](https://coveralls.io/github/jaggx/docplan?branch=main)
[![Latest version](https://img.shields.io/packagist/v/jaggx/docplan)](https://packagist.org/packages/jaggx/docplan)
[![PHP version](https://img.shields.io/packagist/dependency-v/jaggx/docplan/php)](https://packagist.org/packages/jaggx/docplan)
[![PHPStan level max](https://img.shields.io/badge/PHPStan-level%20max-brightgreen)](phpstan.neon)
[![Type coverage 100%](https://img.shields.io/badge/type%20coverage-100%25-brightgreen)](composer.json)
[![License](https://img.shields.io/packagist/l/jaggx/docplan)](LICENSE)

Record [PHPWord](https://github.com/PHPOffice/PHPWord) `TemplateProcessor` operations as a versioned JSON
instruction list, then replay them onto a template later, possibly in another process or on another machine.

Requires PHP 8.4+, `ext-json`, `ext-zip` and `phpoffice/phpword` ^1.4.

## Install

```bash
composer require jaggx/docplan
```

## Concept

PHPWord's `TemplateProcessor` mixes fetching data with editing the document. DocPlan separates the two:

1. The **producer** (`DocPlan::instructions()`) records an ordered list of operations plus their data and
   serializes it as JSON. It never touches PHPWord.
2. The **consumer** (`Renderer`) replays that JSON onto a `TemplateProcessor`, strictly in order.

The JSON never references a template file; you choose the template when you render.

## What it adds over calling PHPWord directly

- **Data work and rendering are decoupled.** Queries, formatting and deciding the document's structure happen once,
  in the producer. The result is a plain JSON document you can store, queue, send to another service or render
  again later, without touching the database again.
- **A strict, versioned format.** Instructions are validated value objects. Unknown keys (`"lmit": 1`), wrong types,
  bad images and impossible table grids are rejected with an exact path such as
  `operations[0].table.rows[1].cells[2].alignment`. A JSON Schema lets non-PHP services produce instructions too.
- **`repeatBlock`.** One call expands a list of rows, including one level of nested rows, into the right clone and
  fill operations. Keys missing from some rows are filled with `null`, so no `${photo#2}` placeholder leaks into
  the output.
- **Tables, images and global state are handled for you.** Tables are described as data (spans, header rows, run
  styles, borders, margins and padding) and built on render. Images travel as validated data URIs; a repeated image is embedded once, and temp
  files are always cleaned up. Delimiter and escaping options are applied for the render only and restored
  afterwards, even when an operation throws.
- **Same output as hand-written code.** A round-trip test checks that builder → JSON → renderer produces the same
  `document.xml` as the equivalent direct `TemplateProcessor` calls.

## Performance

`composer bench` builds a document with N tables (10 rows each, one simulated database query per table) in two
ways: directly with `TemplateProcessor`, with the queries interleaved, and with the library, rendering from
instructions built beforehand. Both produce a byte-identical `document.xml`. Median of 5 runs, PHP 8.5:

| Workload | Direct (queries + PHPWord) | Render from ready JSON | Saved |
|---|---:|---:|---:|
| 100 tables, 0 ms per query | 153 ms | 156 ms | −3 ms |
| 100 tables, 2 ms per query | 391 ms | 170 ms | 220 ms (56%) |
| 100 tables, 10 ms per query | 1210 ms | 172 ms | 1038 ms (86%) |
| 300 tables, 2 ms per query | 1646 ms | 911 ms | 735 ms (45%) |

Once the instructions exist, producing the document costs only the rendering. The time saved is essentially all the
query and data-preparation time. Reading the JSON back costs a few milliseconds per 100 tables (the 0 ms row).
Producing the instructions takes about as long as the queries themselves, since building them needs no PHPWord.
Building and rendering in one go costs the same as the direct approach, within a few percent. Try your own
numbers with `composer bench -- --tables=300 --rows=50 --latency-ms=15`.

## Producer

```php
use Jaggx\DocPlan\DocPlan;
use Jaggx\DocPlan\Builder\{Image, Table};

$png = base64_encode(file_get_contents('photo.png'));

$doc = DocPlan::instructions()
    ->escape(true)
    ->setValue('customer', $customer->name)
    ->setImage('logo', Image::fromFile('logo.png', width: 120))
    ->table('summary', Table::make()->style('Grid Table 4')->header(['Item', 'Qty'])->row(['Widget', '2']))
    ->repeatBlock('items', [
        ['title' => 'A', 'photo' => Image::fromBase64($png, 'image/png'), 'lines' => [['text' => 'x'], ['text' => 'y']]],
        ['title' => 'B', 'photo' => null, 'lines' => []],
    ]);

$json = $doc->toJson();   // also toArray()
```

`repeatBlock` expands to `cloneBlock` plus one fill per row key (`title#1`, `title#2`, ...). A list of rows as a
value is a nested block (one level deep). The low-level `setValue`, `setImage`, `cloneBlock`, `deleteBlock` and
`setTable` are available too. Builder methods emit operations in call order.

## Consumer

```php
use Jaggx\DocPlan\Renderer;

$rendered = new Renderer(maxImageBytes: null)->apply($templateProcessor, $json); // string|array|Instructions
$rendered->saveAs('/out/report.docx');   // or ->save(): string (temp path), ->processor(): TemplateProcessor

Renderer::render('/tpl/report.docx', $json, '/out/report.docx'); // convenience wrapper
```

Renderer options:

- `maxImageBytes` rejects an image larger than the limit before any temp file is written. The error carries the
  path `operations[i].src`. Off by default.
- `tempDirectory` is the base directory for decoded images (default `sys_get_temp_dir()`). Temp images are deleted
  after save, on failure, or when the rendered document is destroyed.

Invalid input throws `InvalidInstructions` with the offending path, for example `operations[3].src`.

## JSON format

```json
{
  "version": 2,
  "options": { "macroOpening": "${", "macroClosing": "}", "escape": true },
  "operations": [
    { "op": "setValue", "name": "customer", "value": "Acme & Co.", "limit": 1 },
    { "op": "cloneBlock", "name": "items", "count": 3 }
  ]
}
```

The operations are `setValue`, `setImage`, `cloneBlock`, `deleteBlock` and `setTable`. Options are applied before
the first operation and restored afterwards. Images must be PNG, JPEG, GIF, BMP, WMF or EMF, and the decoded
bytes must match the declared MIME type. The full format is in [docs/SPEC.md](docs/SPEC.md). A JSON Schema
(draft-07) for non-PHP producers is in [resources/schema/v2.json](resources/schema/v2.json).

## Value notes

- `setValue` values are cast with PHP rules: `true` becomes `"1"`, `false` and `null` become `""`.
- A `null` value (including a missing key in a `repeatBlock` row) also clears inline-args placeholders such as
  `${photo:50:50}`.

## Limitations

- Block nesting is one level deep.
- JSON integer fields must be JSON integers (`2`, not `2.0`), even though draft-07 `"integer"` accepts `2.0`.
- Table background shading, first-row styles and table border line types are not supported: PHPWord 1.4 writes
  invalid XML for the first two and ignores the third. Set shading and line types on cells instead. Floating table
  position is not supported.

## Upgrading from 1.x

2.0 names every table option after its PHPWord 1.4 style key and accepts exactly PHPWord's values. It is a hard
break:

| 1.x | 2.0 |
|---|---|
| `"version": 1` | `"version": 2`; version 1 is rejected (`unsupported version 1`), with no translation layer |
| row `header` | `tblHeader` |
| cell `colspan` | `gridSpan` |
| run `font` | `name` |
| run `underline: true\|false` | `underline: <Font::UNDERLINE_* value>` (18 values, including `none` and `single`) |
| `resources/schema/v1.json` | `resources/schema/v2.json` |

Stored version 1 JSON is rejected: rebuild it with the producer. In PHP, the constructor parameters follow the
same names (`new CellSpec('x', gridSpan: 2)`, `new RunSpec('t', underline: 'single', name: 'Arial')`), and so do
the public properties: `RowSpec::$header` is now `$tblHeader`, `CellSpec::$colspan` is `$gridSpan`, `RunSpec::$font`
is `$name`, and `RunSpec::$underline` is a `?string` instead of a `?bool`. Builder methods such as `Table::header()`
keep their names.

Newly accepted values:

- cell `valign`: `both`;
- cell `alignment`: `mediumKashida`, `distribute`, `numTab`, `highKashida`, `lowKashida`, `thaiDistribute`
  (the deprecated `left`, `right` and `justify` are still rejected);
- table `unit`: `nil`;
- every colour field: `auto`, besides a 6-digit hex value;
- run `underline`: `none`, `dash`, `dashHeavy`, `dashLong`, `dashLongHeavy`, `dbl`, `dotDash`, `dotDashHeavy`,
  `dotDotDash`, `dotDotDashHeavy`, `dotted`, `dottedHeavy`, `heavy`, `single`, `wavy`, `wavyDbl`, `wavyHeavy`,
  `words`.

Table `width` and row `height` must now be `>= 0`.

## Errors

Builder methods throw `\InvalidArgumentException`, in some cases the subtypes `InvalidField` or `InvalidImageData`.
Parsing JSON throws `InvalidInstructions`. Saving to an unwritable path throws `\RuntimeException`.

## Development

```bash
composer ci      # lint -> analyse -> test -> types
composer bench   # direct PHPWord vs rendering from instructions
```
