<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering\Handler;

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Instructions\Operation\SetValue;

/**
 * @internal
 */
final class SetValueHandler
{
    public function apply(TemplateProcessor $tp, SetValue $op): void
    {
        $value = $op->value === null ? '' : (string) $op->value;
        $limit = $op->limit ?? TemplateProcessor::MAXIMUM_REPLACEMENTS_DEFAULT;
        $tp->setValue($op->name, $value, $limit);

        if ($op->value !== null) {
            return;
        }

        // A null value must also clear inline-args variants such as `name:50:50`
        // (getVariables() honours the active macro delimiters).
        foreach ($tp->getVariables() as $variable) {
            if (str_starts_with($variable, "{$op->name}:")) {
                $tp->setValue($variable, '', $limit);
            }
        }
    }
}
