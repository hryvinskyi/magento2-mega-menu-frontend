<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use Hryvinskyi\MegaMenuFrontend\Model\Render\EntryClasses;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Partials;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PictureAttributes;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the parts inside a block of one printed menu are printed from: their pictures, the classes of their links,
 * the classes and the words of an "All …" link, and what a block's own ids end with
 *
 * The template of a kind of block receives one as `$view`, and the renderer of that kind is handed the same object;
 * both read it through `BlockViewInterface`. A picture waits for its panel, or loads with the page, as this menu's
 * choice and the store view's setting say — found once for the whole print.
 *
 * @api
 */
class BlockParts implements BlockViewInterface, ArgumentInterface
{
    private const PICTURE_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/picture.phtml';

    /**
     * @param PictureAttributes $pictureAttributes
     * @param EntryClasses $classes
     * @param ElementIds $ids
     * @param Partials $partials
     * @param PrintedMenu $printed The print these parts belong to
     * @param WrittenLinkInterface|null $head The link in the head of the panel these parts stand in; null for none
     */
    public function __construct(
        private readonly PictureAttributes $pictureAttributes,
        private readonly EntryClasses $classes,
        private readonly ElementIds $ids,
        private readonly Partials $partials,
        private readonly PrintedMenu $printed,
        private readonly ?WrittenLinkInterface $head = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getMenu(): WrittenMenuInterface
    {
        return $this->printed->menu();
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->printed->storeId();
    }

    /**
     * @inheritDoc
     */
    public function getCustomerGroupId(): int
    {
        return $this->printed->customerGroupId();
    }

    /**
     * @inheritDoc
     */
    public function getBlockName(WrittenBlockInterface $block): string
    {
        return $this->ids->block($this->printed->code(), $this->printed->idSuffix(), $block->getKey());
    }

    /**
     * @inheritDoc
     */
    public function getLinkClasses(WrittenLinkInterface $link): string
    {
        return $this->classes->ofLink($link);
    }

    /**
     * @inheritDoc
     */
    public function getAllClasses(WrittenLinkInterface $link): string
    {
        return $this->classes->ofAllLink($link, $this->head);
    }

    /**
     * @inheritDoc
     */
    public function getAllText(WrittenEntryInterface $entry): string
    {
        return $this->printed->allText($entry->getTitle(), $entry->getLink(), $entry->getCount());
    }

    /**
     * @inheritDoc
     */
    public function getPicture(WrittenPictureInterface $picture): array
    {
        return $this->getPictureAttributes(
            $picture->getUrl(),
            $picture->getUrl2x(),
            $picture->getWidth(),
            $picture->getHeight(),
            $picture->getAlt()
        );
    }

    /**
     * @inheritDoc
     */
    public function getPictureAttributes(string $url, string $url2x, int $width, int $height, string $alt): array
    {
        return $this->pictureAttributes->of($url, $url2x, $width, $height, $alt, $this->printed->picturesWait());
    }

    /**
     * @inheritDoc
     */
    public function renderPicture(array $attributes): string
    {
        return $this->partials->render(self::PICTURE_TEMPLATE, ['picture' => $attributes]);
    }
}
