<?php

declare(strict_types=1);

namespace Jaggx\DocPlan;

use Jaggx\DocPlan\Builder\InstructionsBuilder;

final class DocPlan
{
    public static function instructions(): InstructionsBuilder
    {
        return new InstructionsBuilder();
    }
}
