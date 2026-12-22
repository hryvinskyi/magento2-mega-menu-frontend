<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Hryvinskyi\MegaMenuFrontend\Api\PicturedBlockInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Filter links, each with the swatch of its value when the block shows swatches
 *
 * The written menu hands a swatch on as a hex colour or as a picture's path in the media folder, and nothing
 * else: a colour is printed as the swatch's background, a picture as a picture of a swatch's size.
 */
class FilterRenderer extends TemplateBlockRenderer implements PicturedBlockInterface
{
    private const COLOUR_MARK = '#';
    private const SWATCH_CLASS = 'mm__swatch';
    private const SWATCH_SIZE = 16;

    /**
     * @param StoreManagerInterface $stores
     * @param string $kind
     * @param string $template
     */
    public function __construct(
        private readonly StoreManagerInterface $stores,
        string $kind,
        string $template
    ) {
        parent::__construct($kind, $template);
    }

    /**
     * @inheritDoc
     *
     * A value that leads nowhere is printed as its title alone, without its swatch.
     */
    public function getPictures(WrittenBlockInterface $part, BlockViewInterface $view): array
    {
        $pictures = [];
        foreach ($part->getEntries() as $entry) {
            $picture = $entry->getLink() === null ? [] : $this->swatch($entry, $view)['picture'];
            if ($picture !== []) {
                $pictures[] = $picture;
            }
        }

        return $pictures;
    }

    /**
     * Get the swatch of a filter link
     *
     * @param WrittenEntryInterface $entry
     * @param BlockViewInterface $view
     * @return array{colour: string, picture: array<string, string>} A colour, or the attributes of a picture; empty
     *                                                               for what the swatch is not
     */
    public function swatch(WrittenEntryInterface $entry, BlockViewInterface $view): array
    {
        $swatch = $entry->getSwatch();
        if ($swatch === '' || str_starts_with($swatch, self::COLOUR_MARK)) {
            return ['colour' => $swatch, 'picture' => []];
        }
        $store = $this->stores->getStore($view->getStoreId());
        $media = $store instanceof Store ? $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) : '';

        return [
            'colour' => '',
            'picture' => ['class' => self::SWATCH_CLASS] + $view->getPictureAttributes(
                $media . $swatch,
                '',
                self::SWATCH_SIZE,
                self::SWATCH_SIZE,
                ''
            ),
        ];
    }
}
