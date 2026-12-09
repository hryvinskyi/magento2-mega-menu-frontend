<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\HomePage;
use Magento\Cms\Api\Data\PageInterface;
use Magento\Cms\Api\GetPageByIdentifierInterface;
use Magento\Cms\Helper\Page as CmsPages;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The page a store view calls its home page: the one its own setting names, and none where that setting names
 * nothing or names a page the store view does not show
 *
 * The setting is read in the store view's own scope and the page is looked for in it, so two store views of one
 * shop each have the home page they were given.
 */
class HomePageTest extends TestCase
{
    /**
     * The store view whose home page is asked for
     */
    private const STORE = 3;

    /**
     * The page that store view shows, and the id the shop keeps it under
     */
    private const SHOWN = 'the-front-page';
    private const PAGE = 12;

    /**
     * What a store view's setting can hold, and the page it then calls home
     *
     * @return array<string, array{string|null, int|null}>
     */
    public static function settings(): array
    {
        return [
            'the identifier of a page the store view shows' => [self::SHOWN, self::PAGE],
            'that identifier with the id a shop with two such pages writes after it' => [
                self::SHOWN . '|' . self::PAGE,
                self::PAGE,
            ],
            'nothing at all' => [null, null],
            'a page the store view does not show' => ['taken-down', null],
        ];
    }

    #[DataProvider('settings')]
    public function testTheHomePageOfAStoreViewIsThePageItsOwnSettingNames(?string $named, ?int $found): void
    {
        self::assertSame($found, $this->homePage($named)->idIn(self::STORE));
    }

    /**
     * A shop whose store view names this page as its home page, and that shows one page and no other
     *
     * @param string|null $named What the store view's setting holds; null when it holds nothing
     * @return HomePage
     */
    private function homePage(?string $named): HomePage
    {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturnCallback(
            static fn (string $path, string $scope = 'default', mixed $code = null): ?string =>
                $path === CmsPages::XML_PATH_HOME_PAGE
                && $scope === ScopeInterface::SCOPE_STORE
                && $code === self::STORE
                    ? $named
                    : null
        );
        $pages = $this->createStub(GetPageByIdentifierInterface::class);
        $pages->method('execute')->willReturnCallback(
            function (string $identifier, int $storeId): PageInterface {
                self::assertNotSame('', $identifier, 'a store view that names no home page was asked for one');
                self::assertSame(self::STORE, $storeId, 'the store view the home page was looked for in');
                if ($identifier !== self::SHOWN) {
                    throw new NoSuchEntityException(__('The shop shows no page %1.', $identifier));
                }

                return $this->createConfiguredStub(PageInterface::class, ['getId' => self::PAGE]);
            }
        );

        return new HomePage($config, $pages);
    }
}
