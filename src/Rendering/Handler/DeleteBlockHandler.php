<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering\Handler;

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Instructions\Operation\DeleteBlock;

/**
 * Deletes a block by cloning it zero times. TemplateProcessor::deleteBlock()
 * (replaceBlock) has a greedy `<w:p.*>` pattern that also matches `<w:pPr>`
 * and leaves a dangling `<w:p>`, corrupting the document whenever the marker
 * paragraph has properties. cloneBlock() anchors on `<w:p\b` and is safe.
 *
 * @internal
 */
final class DeleteBlockHandler
{
    public function apply(TemplateProcessor $tp, DeleteBlock $op): void
    {
        $tp->cloneBlock($op->name, 0, true, true);
    }
}
