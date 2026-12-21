<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering\Handler;

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Instructions\Operation\SetTable;
use Jaggx\DocPlan\Rendering\TableFactory;

/**
 * @internal
 */
final class SetTableHandler
{
    public function __construct(private readonly TableFactory $factory) {}

    public function apply(TemplateProcessor $tp, SetTable $op): void
    {
        $tp->setComplexBlock($op->name, $this->factory->create($op->table));
    }
}
