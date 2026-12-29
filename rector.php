<?php

declare(strict_types=1);

use PHPForge\CodingStandard\Linter;
use Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAllRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayAnyRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayFindKeyRector;
use Rector\Php84\Rector\Foreach_\ForeachToArrayFindRector;

return Linter::AUTO->rector(
    __DIR__,
    'benchmarks',
    'tally.php',
)
    ->withImportNames(importDocBlockNames: false)
    ->withSkip(
        [
            // A plain loop is faster than a callback per element.
            ForeachToArrayAllRector::class,
            ForeachToArrayAnyRector::class,
            // The rule table is filled once per element name; with `??=`, an assignment on every call gives the same
            // output, so mutation testing cannot tell the two apart.
            IfToNullCoalescingAssignRector::class => [__DIR__ . '/src/AttributeFilter.php'],
        ],
    );
