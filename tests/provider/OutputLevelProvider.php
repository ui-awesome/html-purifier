<?php

declare(strict_types=1);

namespace uiawesome\htmlpurifier\tests\provider;

use uiawesome\htmlpurifier\tests\OutputLevelTest;

/**
 * Data provider for {@see OutputLevelTest} test cases.
 */
final class OutputLevelProvider
{
    /**
     * @return array<string, array{string}>
     */
    public static function barriers(): array
    {
        return [
            'applet' => ['applet'],
            'caption' => ['caption'],
            'cell' => ['td'],
            'header cell' => ['th'],
            'marquee' => ['marquee'],
            'object' => ['object'],
        ];
    }
}
