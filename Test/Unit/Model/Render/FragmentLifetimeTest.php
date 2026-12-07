<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\FragmentLifetime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * How long a menu lives as a fragment of its own under a page cache that includes fragments: only the header's
 * menu that is the same on every page is one; a menu with a rule about the page is written into each page
 */
class FragmentLifetimeTest extends TestCase
{
    /**
     * @return array<string, array{bool, bool, int|null}>
     */
    public static function menus(): array
    {
        return [
            'the header menu without a rule about the page is a fragment for one day' => [true, false, 86400],
            'the header menu with a rule about the page is written into the page' => [true, true, null],
            'a menu placed by hand is written into the page' => [false, false, null],
        ];
    }

    #[DataProvider('menus')]
    public function testOnlyTheHeaderMenuThatIsTheSameOnEveryPageIsAFragment(
        bool $inHeader,
        bool $hasPageRules,
        ?int $lifetime
    ): void {
        self::assertSame($lifetime, (new FragmentLifetime())->of($inHeader, $hasPageRules));
    }
}
