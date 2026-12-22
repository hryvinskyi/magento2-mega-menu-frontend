<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\AdapterBootstraps;
use Hryvinskyi\MegaMenuFrontend\Model\Render\EntryBeside;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStylesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PictureLoading;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a screen reader calls a menu: the header's is the shop's main navigation whatever it is called in the admin,
 * and a menu placed by hand goes by its own name
 */
class PrintedMenuTest extends TestCase
{
    /**
     * @return array<string, array{bool, string}>
     */
    public static function places(): array
    {
        return [
            'in the header' => [true, 'Main'],
            'placed by hand' => [false, 'Autumn 2026, draft 3'],
        ];
    }

    #[DataProvider('places')]
    public function testAMenuIsCalledByWhereItStands(bool $inHeader, string $expected): void
    {
        $printed = new PrintedMenu(
            $this->createStub(ThemeFamiliesInterface::class),
            $this->createStub(AdapterBootstraps::class),
            $this->createStub(PictureLoading::class),
            $this->createStub(OwnStylesInterface::class),
            $this->createStub(EntryBeside::class),
            $this->createConfiguredStub(WrittenMenuInterface::class, ['getName' => 'Autumn 2026, draft 3']),
            inHeader: $inHeader
        );

        self::assertSame($expected, $printed->name());
    }
}
