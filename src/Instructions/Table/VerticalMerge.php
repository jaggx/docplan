<?php

declare(strict_types=1);

namespace Jaggx\DocPlan\Instructions\Table;

/**
 * @internal
 */
enum VerticalMerge
{
    case None;
    case Restart;
    case Continue;
}
