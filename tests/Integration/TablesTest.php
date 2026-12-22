<?php

declare(strict_types=1);

use Jaggx\DocPlan\Instructions\Instructions;
use Jaggx\DocPlan\Builder\Table;
use Jaggx\DocPlan\Instructions\Table\CellSpec;
use Jaggx\DocPlan\Instructions\Table\RunSpec;
use Jaggx\DocPlan\Instructions\Table\TableStyle;
use Jaggx\DocPlan\DocPlan;

/**
 * @return list<string>
 */
function tableCellTexts(Tests\Support\Docx $docx): array
{
    $texts = [];
    $xp = $docx->xpath();
    foreach ($xp->query('//w:tc') ?: [] as $cell) {
        $texts[] = implode('', array_map(
            static fn(DOMNode $t): string => $t->textContent,
            iterator_to_array($xp->query('.//w:t', $cell) ?: []),
        ));
    }

    return $texts;
}

it('builds a table where the placeholder was', function (): void {
    $docx = render('table.docx', DocPlan::instructions()
        ->table('summary', Table::make()->row(['a', 'b'])));

    expect($docx->xpath()->evaluate('count(//w:tbl)'))->toBe(1.0);
    expect($docx->part())->not->toContain('${summary}');
    expect($docx->text())->toContain('Before')->toContain('After');
});

it('writes rows and cell text', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()
        ->columns(2000, 3000, 4000)
        ->row(['a', 'b', 'c'])
        ->row(['d', 'e', 'f'])));

    expect($docx->xpath()->evaluate('count(//w:tr)'))->toBe(2.0);
    expect(tableCellTexts($docx))->toBe(['a', 'b', 'c', 'd', 'e', 'f']);
    expect($docx->xpath()->evaluate('string(//w:tr[1]/w:tc[2]/w:tcPr/w:tcW/@w:w)'))->toBe('3000');
});

it('uses a named template style', function (): void {
    $docx = render('table.docx', DocPlan::instructions()
        ->table('summary', Table::make()->style('Grid Table 4')->row(['a'])));

    expect($docx->xpath()->evaluate('string(//w:tblPr/w:tblStyle/@w:val)'))->toBe('Grid Table 4');
});

it('applies an inline table style', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()
        ->style(new TableStyle(borderSize: 6, borderColor: '112233', width: 5000, unit: 'dxa', alignment: 'center', layout: 'fixed'))
        ->row(['a'])));

    expect($docx->xpath()->evaluate('string(//w:tblPr/w:tblBorders/w:top/@w:color)'))->toBe('112233');
    expect($docx->xpath()->evaluate('string(//w:tblPr/w:tblW/@w:w)'))->toBe('5000');
    expect($docx->xpath()->evaluate('string(//w:tblPr/w:jc/@w:val)'))->toBe('center');
    expect($docx->xpath()->evaluate('string(//w:tblPr/w:tblLayout/@w:type)'))->toBe('fixed');
});

it('applies per-side table borders, margins, spacing, indent and bidi', function (): void {
    $json = ['version' => Instructions::VERSION, 'operations' => [['op' => 'setTable', 'name' => 'summary', 'table' => [
        'style' => ['borderTopSize' => 12, 'borderSize' => 4, 'borderColor' => '000000', 'borderInsideHColor' => 'FF0000',
            'cellMarginLeft' => 200, 'cellMargin' => 80, 'cellSpacing' => 20, 'indent' => 240, 'bidiVisual' => true],
        'rows' => [['cells' => ['a', 'b']], ['cells' => ['c', 'd']]],
    ]]]];
    $xp = render('table.docx', $json)->xpath();

    expect($xp->evaluate('string(//w:tblBorders/w:top/@w:sz)'))->toBe('12')
        ->and($xp->evaluate('string(//w:tblBorders/w:left/@w:sz)'))->toBe('4')
        ->and($xp->evaluate('string(//w:tblBorders/w:insideH/@w:color)'))->toBe('FF0000')
        ->and($xp->evaluate('string(//w:tblBorders/w:insideV/@w:color)'))->toBe('000000')
        ->and($xp->evaluate('string(//w:tblCellMar/w:left/@w:w)'))->toBe('200')
        ->and($xp->evaluate('string(//w:tblCellMar/w:top/@w:w)'))->toBe('80')
        ->and($xp->evaluate('string(//w:tblPr/w:tblCellSpacing/@w:w)'))->toBe('20')
        ->and($xp->evaluate('string(//w:tblPr/w:tblInd/@w:w)'))->toBe('240')
        ->and($xp->evaluate('string(//w:tblPr/w:tblInd/@w:type)'))->toBe('dxa')
        ->and($xp->evaluate('string(//w:tblPr/w:bidiVisual/@w:val)'))->toBe('1');
});

it('marks header rows', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()
        ->header(['H1', 'H2'], 400)
        ->row(['a', 'b'])));

    expect($docx->xpath()->evaluate('count(//w:tr[1]/w:trPr/w:tblHeader)'))->toBe(1.0);
    expect($docx->xpath()->evaluate('count(//w:tr[2]/w:trPr/w:tblHeader)'))->toBe(0.0);
    expect($docx->xpath()->evaluate('string(//w:tr[1]/w:trPr/w:trHeight/@w:val)'))->toBe('400');
});

it('keeps rows together and fixes their height', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()
        ->row(['a'], 400, cantSplit: true, exactHeight: true)
        ->row(['b'], 400)));

    $xp = $docx->xpath();
    expect($xp->evaluate('count(//w:tr[1]/w:trPr/w:cantSplit)'))->toBe(1.0)
        ->and($xp->evaluate('string(//w:tr[1]/w:trPr/w:trHeight/@w:hRule)'))->toBe('exact')
        ->and($xp->evaluate('count(//w:tr[2]/w:trPr/w:cantSplit)'))->toBe(0.0)
        ->and($xp->evaluate('string(//w:tr[2]/w:trPr/w:trHeight/@w:hRule)'))->toBe('atLeast');
});

it('applies gridSpan and rowspan', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()
        ->columns(1000, 1000, 1000)
        ->row([new CellSpec('wide', gridSpan: 2, rowspan: 2), 'x'])
        ->row(['y'])));

    $xp = $docx->xpath();
    expect($xp->evaluate('string(//w:tr[1]/w:tc[1]/w:tcPr/w:gridSpan/@w:val)'))->toBe('2');
    expect($xp->evaluate('string(//w:tr[1]/w:tc[1]/w:tcPr/w:tcW/@w:w)'))->toBe('2000');
    expect($xp->evaluate('string(//w:tr[1]/w:tc[1]/w:tcPr/w:vMerge/@w:val)'))->toBe('restart');
    // continuation cell: vMerge without val, same gridSpan as its restart cell
    expect($xp->evaluate('count(//w:tr[2]/w:tc[1]/w:tcPr/w:vMerge)'))->toBe(1.0);
    expect($xp->evaluate('count(//w:tr[2]/w:tc[1]/w:tcPr/w:vMerge[@w:val="restart"])'))->toBe(0.0);
    expect($xp->evaluate('string(//w:tr[2]/w:tc[1]/w:tcPr/w:gridSpan/@w:val)'))->toBe('2');
    expect($xp->evaluate('count(//w:tr[2]/w:tc)'))->toBe(2.0);
});

it('styles runs and cells', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()->row([
        new CellSpec(
            [new RunSpec('Total '), new RunSpec('€ 10', bold: true, italic: true, underline: 'single', size: 12, color: 'FF0000', name: 'Arial')],
            alignment: 'end',
            bgColor: 'F2F2F2',
            valign: 'center',
        ),
    ])));

    $xp = $docx->xpath();
    expect($xp->evaluate('string(//w:r[w:rPr/w:b]/w:t)'))->toBe('€ 10');
    expect($xp->evaluate('count(//w:r[w:rPr/w:i and w:rPr/w:u[@w:val="single"]])'))->toBe(1.0);
    expect($xp->evaluate('string(//w:r/w:rPr/w:color/@w:val)'))->toBe('FF0000');
    expect($xp->evaluate('string(//w:r/w:rPr/w:rFonts/@w:ascii)'))->toBe('Arial');
    expect($xp->evaluate('string(//w:tcPr/w:shd/@w:fill)'))->toBe('F2F2F2');
    expect($xp->evaluate('string(//w:tcPr/w:vAlign/@w:val)'))->toBe('center');
    expect($xp->evaluate('string(//w:tc//w:pPr/w:jc/@w:val)'))->toBe('end');
});

it('renders PHPWord-only values', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()->row([
        new CellSpec([new RunSpec('x', color: 'auto')], bgColor: 'auto', valign: 'both'),
    ])));

    $xp = $docx->xpath();
    expect($xp->evaluate('count(//w:tcPr/w:vAlign[@w:val="both"])'))->toBe(1.0);
    expect($xp->evaluate('count(//w:tcPr/w:shd[@w:fill="auto"])'))->toBe(1.0);
    expect($xp->evaluate('count(//w:rPr/w:color[@w:val="auto"])'))->toBe(1.0);
});

it('passes underline and font name through', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()->row([
        new CellSpec([new RunSpec('w', underline: 'wavy', name: 'Arial'), new RunSpec('n', underline: 'none')]),
    ])));

    $xp = $docx->xpath();
    expect($xp->evaluate('count(//w:rPr/w:u[@w:val="wavy"])'))->toBe(1.0);
    expect($xp->evaluate('count(//w:rFonts[@w:ascii="Arial"])'))->toBe(1.0);
    expect($xp->evaluate('count(//w:r[w:t="n"]/w:rPr/w:u[@w:val!="none"])'))->toBe(0.0);
});

it('applies cell borders, padding, text direction and noWrap', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()->row([
        new CellSpec(
            'a',
            borderSize: 4,
            borderTopSize: 12,
            borderColor: '00FF00',
            borderStyle: 'dashed',
            borderBottomStyle: 'double',
            paddingTop: 50,
            paddingLeft: 100,
            textDirection: 'btLr',
            noWrap: false,
        ),
        'b',
    ])));
    $xp = $docx->xpath();
    $tc = '//w:tr[1]/w:tc[1]/w:tcPr';

    expect($xp->evaluate("string({$tc}/w:tcBorders/w:top/@w:sz)"))->toBe('12')
        ->and($xp->evaluate("string({$tc}/w:tcBorders/w:left/@w:sz)"))->toBe('4')
        ->and($xp->evaluate("string({$tc}/w:tcBorders/w:top/@w:val)"))->toBe('dashed')
        ->and($xp->evaluate("string({$tc}/w:tcBorders/w:bottom/@w:val)"))->toBe('double')
        ->and($xp->evaluate("string({$tc}/w:tcBorders/w:left/@w:color)"))->toBe('00FF00')
        ->and($xp->evaluate("string({$tc}/w:tcMar/w:top/@w:w)"))->toBe('50')
        ->and($xp->evaluate("string({$tc}/w:tcMar/w:start/@w:w)"))->toBe('100')
        ->and($xp->evaluate("string({$tc}/w:textDirection/@w:val)"))->toBe('btLr')
        ->and($xp->evaluate("count({$tc}/w:noWrap)"))->toBe(0.0)
        ->and($xp->evaluate('count(//w:tr[1]/w:tc[2]/w:tcPr/w:noWrap)'))->toBe(1.0);
});

it('applies per-side cell borders over the shorthand regardless of key order', function (): void {
    $json = ['version' => Instructions::VERSION, 'operations' => [['op' => 'setTable', 'name' => 'summary', 'table' => [
        'rows' => [['cells' => [['content' => 'a', 'borderTopSize' => 12, 'borderSize' => 4]]]],
    ]]]];
    $xp = render('table.docx', $json)->xpath();
    $tc = '//w:tr[1]/w:tc[1]/w:tcPr';

    expect($xp->evaluate("string({$tc}/w:tcBorders/w:top/@w:sz)"))->toBe('12')
        ->and($xp->evaluate("string({$tc}/w:tcBorders/w:bottom/@w:sz)"))->toBe('4');
});

it('repeats cell borders on vertical merge continuations', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()
        ->row([new CellSpec('m', rowspan: 2, borderBottomSize: 12, bgColor: 'EEEEEE'), 'x'])
        ->row(['y'])));
    $xp = $docx->xpath();

    expect($xp->evaluate('string(//w:tr[2]/w:tc[1]/w:tcPr/w:tcBorders/w:bottom/@w:sz)'))->toBe('12')
        ->and($xp->evaluate('count(//w:tr[2]/w:tc[1]/w:tcPr/w:shd)'))->toBe(0.0);
});

it('renders plain text cells without escape', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->table('summary', Table::make()->row(['Plain text', '42'])));

    expect(tableCellTexts($docx))->toBe(['Plain text', '42']);
});

it('escapes cell text when asked', function (): void {
    $docx = render('table.docx', DocPlan::instructions()->escape(true)->table('summary', Table::make()
        ->row(['A & B', new CellSpec([new RunSpec('<C> & D')])])));

    expect(tableCellTexts($docx))->toBe(['A & B', '<C> & D']);
});

it('builds tables inside repeated blocks', function (): void {
    $docx = render('blocks.docx', DocPlan::instructions()->repeatBlock('items', [
        ['summary' => Table::make()->row(['a'])],
        ['summary' => Table::make()->row(['b'])],
    ]));

    expect($docx->xpath()->evaluate('count(//w:tbl)'))->toBe(2.0);
});

it('skips a missing table placeholder', function (): void {
    $docx = render('table.docx', DocPlan::instructions()
        ->table('nope', Table::make()->row(['a'])));

    expect($docx->xpath()->evaluate('count(//w:tbl)'))->toBe(0.0);
    expect($docx->part())->toContain('${summary}');
});
