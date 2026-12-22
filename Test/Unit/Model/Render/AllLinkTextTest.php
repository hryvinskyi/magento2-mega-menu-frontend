<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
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
 * What the link that leads to a submenu's own page reads: "All" of a category, whose name stays as the merchant
 * wrote it, with the number its page lists when one is asked for; any other page goes by its own title
 */
class AllLinkTextTest extends TestCase
{
    private const CATEGORY = 'c12';
    private const CMS_PAGE = 'psize-guide';
    private const ADDRESS = '';

    /**
     * @return array<string, array{string|null, int|null, string}>
     */
    public static function links(): array
    {
        return [
            'a category' => [self::CATEGORY, null, 'All New in from A.P.C.'],
            'a category with the number its page lists' => [self::CATEGORY, 12, 'All New in from A.P.C. (12)'],
            'a page of the shop' => [self::CMS_PAGE, null, 'New in from A.P.C.'],
            'an address' => [self::ADDRESS, null, 'New in from A.P.C.'],
            'no link' => [null, null, 'New in from A.P.C.'],
        ];
    }

    #[DataProvider('links')]
    public function testOnlyACategoryIsReadAsAllOfIt(?string $target, ?int $count, string $expected): void
    {
        $printed = new PrintedMenu(
            $this->createStub(ThemeFamiliesInterface::class),
            $this->createStub(AdapterBootstraps::class),
            $this->createStub(PictureLoading::class),
            $this->createStub(OwnStylesInterface::class),
            $this->createStub(EntryBeside::class),
            $this->createStub(WrittenMenuInterface::class)
        );
        $link = $target === null ? null : (new WrittenFactoryFake())->link('/new', false, $target);

        self::assertSame($expected, $printed->allText('New in from A.P.C.', $link, $count));
    }
}
