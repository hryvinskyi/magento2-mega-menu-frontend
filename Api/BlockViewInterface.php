<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;

/**
 * What the template of a kind of block reads, and what the renderer of that kind is given
 *
 * The template receives one as `$view`, beside the written block as `$part` and the kind's renderer as `$renderer`;
 * the methods a renderer calls on it take the same object. It answers for the one printing it belongs to: the menu
 * being printed, its store view and the customer group it is printed for, the name a block's own ids end with, the classes of a link, the classes and the
 * words of an "All …" link, and the pictures of the parts the block shows — each marked for lazy loading when the
 * menu's pictures wait until their panel first opens.
 *
 * @api
 */
interface BlockViewInterface
{
    /**
     * Get the menu printed, as the visit is shown it
     *
     * @return WrittenMenuInterface
     */
    public function getMenu(): WrittenMenuInterface;

    /**
     * Get the store view the menu is printed for
     *
     * @return int
     */
    public function getStoreId(): int;

    /**
     * Get the customer group the menu is printed for: the visitor's own, or in a preview the one chosen there
     *
     * @return int
     */
    public function getCustomerGroupId(): int;

    /**
     * Get the name of a block within the page, which the ids of what the block prints end with
     *
     * @param WrittenBlockInterface $block
     * @return string
     */
    public function getBlockName(WrittenBlockInterface $block): string;

    /**
     * Get the classes of a link
     *
     * @param WrittenLinkInterface $link
     * @return string
     */
    public function getLinkClasses(WrittenLinkInterface $link): string;

    /**
     * Get the classes of the "All …" link a block ends with, marked when the head of its panel leads to the same page
     *
     * @param WrittenLinkInterface $link
     * @return string
     */
    public function getAllClasses(WrittenLinkInterface $link): string;

    /**
     * Get the text of the link that leads to an entry's own target: "All ‹title›" for a category, with the number its
     * page lists when the entry carries one, and the title alone for anything else
     *
     * @param WrittenEntryInterface $entry
     * @return string
     */
    public function getAllText(WrittenEntryInterface $entry): string;

    /**
     * Get the attributes of a written picture
     *
     * @param WrittenPictureInterface $picture
     * @return array<string, string> Attribute name → value, not yet escaped
     */
    public function getPicture(WrittenPictureInterface $picture): array;

    /**
     * Get the attributes of a picture of a given size
     *
     * @param string $url
     * @param string $url2x '' when there is no file of twice the size
     * @param int $width
     * @param int $height
     * @param string $alt
     * @return array<string, string> Attribute name → value, not yet escaped
     */
    public function getPictureAttributes(string $url, string $url2x, int $width, int $height, string $alt): array;

    /**
     * Print a picture's element
     *
     * @param array<string,string> $attributes Attribute name → value, not yet escaped
     * @return string
     */
    public function renderPicture(array $attributes): string;
}
