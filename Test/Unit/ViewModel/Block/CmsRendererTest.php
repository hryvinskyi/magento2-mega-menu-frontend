<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedCmsBlocks;
use Hryvinskyi\MegaMenuFrontend\ViewModel\Block\CmsRenderer;
use Magento\Cms\Api\Data\BlockInterface;
use Magento\Cms\Api\GetBlockByIdentifierInterface;
use Magento\Cms\Model\Template\Filter;
use Magento\Cms\Model\Template\FilterProvider;
use PHPUnit\Framework\TestCase;

/**
 * A CMS block whose content prints a menu that shows the same block is printed once, and can be printed again after
 */
class CmsRendererTest extends TestCase
{
    public function testABlockThatPrintsAMenuShowingItAgainIsPrintedOnceEachTimeItIsAskedFor(): void
    {
        $blocks = $this->createStub(GetBlockByIdentifierInterface::class);
        $blocks->method('execute')->willReturnCallback(
            fn (string $identifier): BlockInterface => $this->createConfiguredStub(BlockInterface::class, [
                'isActive' => true,
                'getContent' => $identifier,
            ])
        );
        $filter = $this->createStub(Filter::class);
        $renderer = new CmsRenderer(
            $blocks,
            $this->createConfiguredStub(FilterProvider::class, ['getBlockFilter' => $filter]),
            new PrintedCmsBlocks(),
            'cms',
            'Vendor_Module::cms.phtml'
        );
        $view = $this->createConfiguredStub(BlockViewInterface::class, ['getStoreId' => 1]);
        $filter->method('filter')->willReturnCallback(
            fn (string $content): string => $content === 'help'
                ? 'help (' . $renderer->getContent($this->showing('help'), $view)
                    . $renderer->getContent($this->showing('contacts'), $view) . ')'
                : $content
        );

        self::assertSame(
            ['help (contacts)', 'help (contacts)'],
            [
                $renderer->getContent($this->showing('help'), $view),
                $renderer->getContent($this->showing('help'), $view),
            ]
        );
    }

    /**
     * A block of a menu that shows a CMS block
     *
     * @param string $identifier
     * @return WrittenBlockInterface
     */
    private function showing(string $identifier): WrittenBlockInterface
    {
        return $this->createConfiguredStub(
            WrittenBlockInterface::class,
            ['getValues' => ['identifier' => $identifier]]
        );
    }
}
