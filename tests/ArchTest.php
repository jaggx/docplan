<?php

declare(strict_types=1);

arch('strict types')->expect('Jaggx\DocPlan')->toUseStrictTypes();

arch('pure layers do not use PHPWord')
    ->expect([
        'Jaggx\DocPlan\Instructions',
        'Jaggx\DocPlan\Builder',
        'Jaggx\DocPlan\Exception',
    ])
    ->not->toUse('PhpOffice');
