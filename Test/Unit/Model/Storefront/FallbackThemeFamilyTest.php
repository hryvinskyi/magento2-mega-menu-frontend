<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Data\Storefront\BarTypeInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Storefront\FallbackThemeFamily;
use Hryvinskyi\MegaMenuFrontend\Model\Storefront\FamilyColours;
use PHPUnit\Framework\TestCase;

/**
 * A family configured with a breakpoint for its bar that is not one of its breakpoints cannot be made: the menu would
 * be asked to become a bar at a width the family does not have
 */
class FallbackThemeFamilyTest extends TestCase
{
    public function testAFamilyWhoseBarStartsAtABreakpointItDoesNotHaveIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new FallbackThemeFamily(
            'trial',
            'Trial',
            ['s' => 640, 'm' => 768],
            'xl',
            '%1: %2; a bar from %3.',
            'trial',
            new FamilyColours(),
            ['ink' => '#333333', 'bar' => '#ffffff', 'panel' => '#ffffff', 'soft' => '#6d6d6d', 'accent' => '#c4281c'],
            $this->createStub(BarTypeInterface::class)
        );
    }
}
