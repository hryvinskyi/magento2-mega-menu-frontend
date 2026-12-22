<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Check\PanelPictures;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BlockRenderers;
use Hryvinskyi\MegaMenuFrontend\Model\Render\EntryBeside;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Partials;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PictureAttributes;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductPictures;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ProductPrices;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Product\ShownProducts;
use Hryvinskyi\MegaMenuFrontend\ViewModel\Block\BannerRenderer;
use Hryvinskyi\MegaMenuFrontend\ViewModel\Block\CategoryGroupRenderer;
use Hryvinskyi\MegaMenuFrontend\ViewModel\Block\FilterRenderer;
use Hryvinskyi\MegaMenuFrontend\ViewModel\Block\ProductsRenderer;
use Magento\Catalog\Model\Product;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The pictures a panel prints are those its blocks print and those beside the titles of its entries; the pictures of
 * a tab are told apart from those shown whichever tab is open
 */
class PanelPicturesTest extends TestCase
{
    private const MEDIA = 'https://shop.test/media/';

    /**
     * @var WrittenFactoryFake
     */
    private WrittenFactoryFake $written;

    protected function setUp(): void
    {
        $this->written = new WrittenFactoryFake();
    }

    public function testEachKindOfBlockGivesThePicturesItPrintsAndAKindNobodyPrintsGivesNone(): void
    {
        $link = $this->written->link('/bags');
        $swatch = 'attribute/swatch/red.png';
        $panel = $this->written->panel([
            $this->column([
                $this->written->block('ban', 'ban', 'banner', picture: $this->picture('banner.jpg')),
                $this->written->block('plain', 'plain', 'banner'),
            ]),
            $this->column([
                $this->written->block('tiles', 'tiles', 'cats', entries: [
                    $this->written->entry('a', 'tiles', 'Bags', $link, picture: $this->picture('bags.jpg')),
                    $this->written->entry('b', 'tiles', 'No picture', $link),
                    $this->written->entry('c', 'tiles', 'No page', picture: $this->picture('not-printed.jpg')),
                ]),
                $this->written->block('colours', 'colours', 'filter', entries: [
                    $this->written->entry('d', 'colours', 'Red', $link, swatch: $swatch),
                    $this->written->entry('e', 'colours', 'Blue', $link, swatch: '#0000ff'),
                    $this->written->entry('f', 'colours', 'No page', swatch: 'attribute/swatch/none.png'),
                ]),
                $this->written->block('new', 'new', 'products'),
                $this->written->block('odd', 'odd', 'nobody-prints', picture: $this->picture('odd.jpg')),
            ]),
        ]);

        $pictures = $this->pictures()->of($panel, $this->view());

        self::assertSame(
            ['banner.jpg', 'bags.jpg', self::MEDIA . $swatch, 'tote.jpg', 'satchel.jpg'],
            array_column($pictures['shared'], 'src')
        );
        self::assertSame([], $pictures['tabs']);
    }

    public function testEachTabKeepsItsOwnPictures(): void
    {
        $banner = fn (string $file): WrittenColumnInterface => $this->column([
            $this->written->block($file, $file, 'banner', picture: $this->picture($file)),
        ]);
        $panel = $this->written->submenu('tabs', false, [], [$banner('beside.jpg')], [
            $this->written->tab('women', 'top', 'Women', null, null, [$banner('women.jpg'), $banner('both.jpg')]),
            $this->written->tab('men', 'top', 'Men', null, null, [$banner('both.jpg')]),
            $this->written->tab('kids', 'top', 'Kids', null, null, []),
        ]);

        $pictures = $this->pictures()->of($panel, $this->view());

        self::assertSame(['beside.jpg'], array_column($pictures['shared'], 'src'));
        self::assertSame(
            [['women.jpg', 'both.jpg'], ['both.jpg'], []],
            array_map(static fn (array $tab): array => array_column($tab, 'src'), $pictures['tabs'])
        );
    }

    public function testADropdownGivesThePicturesBesideItsTitlesAtEveryDepth(): void
    {
        $deeper = $this->written->dropdown([$this->besideTitle('boots.png'), $this->written->entry('x', 'x', 'X')]);
        $panel = $this->written->dropdown([$this->besideTitle('shoes.png', $deeper), $this->besideTitle('hats.png')]);

        self::assertSame(
            ['shoes.png', 'boots.png', 'hats.png'],
            array_column($this->pictures()->of($panel, $this->view())['shared'], 'src')
        );
    }

    /**
     * An entry with a picture beside its title
     *
     * @param string $file
     * @param WrittenSubmenuInterface|null $submenu
     * @return WrittenEntryInterface
     */
    private function besideTitle(
        string $file,
        ?WrittenSubmenuInterface $submenu = null
    ): WrittenEntryInterface {
        return $this->written->entry(
            $file,
            $file,
            'Title',
            submenu: $submenu,
            design: $this->written->design([], '', $this->picture($file), '')
        );
    }

    private function picture(string $file): WrittenPictureInterface
    {
        return $this->written->picture($file, '', 440, 550, '');
    }

    /**
     * @param list<WrittenBlockInterface> $blocks
     * @return WrittenColumnInterface
     */
    private function column(array $blocks): WrittenColumnInterface
    {
        return $this->written->column('c', 'c', 6, [], [], $blocks);
    }

    /**
     * The pictures as the storefront's own renderers print them, in a shop whose products blocks show two products
     *
     * @return PanelPictures
     */
    private function pictures(): PanelPictures
    {
        $stores = $this->createConfiguredStub(StoreManagerInterface::class, [
            'getStore' => $this->createConfiguredStub(Store::class, ['getBaseUrl' => self::MEDIA]),
        ]);
        $shown = $this->createConfiguredStub(ShownProducts::class, ['of' => [
            $this->createConfiguredStub(Product::class, ['getName' => 'tote']),
            $this->createConfiguredStub(Product::class, ['getName' => 'satchel']),
        ]]);
        $productPictures = $this->createStub(ProductPictures::class);
        $productPictures->method('of')->willReturnCallback(static fn (Product $product): array => [
            'url' => $product->getName() . '.jpg', 'width' => 240, 'height' => 300, 'alt' => '',
        ]);

        return new PanelPictures(
            new BlockRenderers([
                new BannerRenderer('banner', 'Vendor_Module::banner.phtml'),
                new CategoryGroupRenderer('cats', 'Vendor_Module::cats.phtml'),
                new FilterRenderer($stores, 'filter', 'Vendor_Module::filter.phtml'),
                new ProductsRenderer(
                    $shown,
                    $this->createStub(ProductPrices::class),
                    $productPictures,
                    'products',
                    'Vendor_Module::products.phtml'
                ),
            ]),
            new EntryBeside(
                $this->createStub(PartIconDrawings::class),
                new PictureAttributes(),
                $this->createStub(Partials::class)
            )
        );
    }

    private function view(): BlockViewInterface
    {
        $attributes = static fn (string $url, string $url2x, int $width, int $height, string $alt): array =>
            (new PictureAttributes())->of($url, $url2x, $width, $height, $alt, true);
        $view = $this->createStub(BlockViewInterface::class);
        $view->method('getPictureAttributes')->willReturnCallback($attributes);
        $view->method('getPicture')->willReturnCallback(
            static fn (WrittenPictureInterface $picture): array => $attributes(
                $picture->getUrl(),
                $picture->getUrl2x(),
                $picture->getWidth(),
                $picture->getHeight(),
                $picture->getAlt()
            )
        );

        return $view;
    }
}
