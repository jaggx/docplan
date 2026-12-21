<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Rendering\Handler;

use PhpOffice\PhpWord\TemplateProcessor;
use Jaggx\DocPlan\Instructions\Operation\SetImage;
use Jaggx\DocPlan\Rendering\ImageStore;

/**
 * @internal
 */
final class SetImageHandler
{
    public function __construct(private readonly ImageStore $store) {}

    public function apply(TemplateProcessor $tp, SetImage $op): void
    {
        $replace = ['path' => $this->store->pathFor($op->image)];
        if ($op->width !== null) {
            $replace['width'] = (string) $op->width;
        }
        if ($op->height !== null) {
            $replace['height'] = (string) $op->height;
        }
        if ($op->ratio !== null) {
            $replace['ratio'] = $op->ratio ? 'true' : 'false';
        }

        $tp->setImageValue($op->name, $replace, $op->limit ?? TemplateProcessor::MAXIMUM_REPLACEMENTS_DEFAULT);
    }
}
