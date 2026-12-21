<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering\Handler;

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Instructions\Operation\CloneBlock;

/**
 * @internal
 */
final class CloneBlockHandler
{
    public function apply(TemplateProcessor $tp, CloneBlock $op): void
    {
        $tp->cloneBlock($op->name, $op->count, true, true);
    }
}
