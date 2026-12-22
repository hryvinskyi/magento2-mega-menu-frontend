<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel;

use Hryvinskyi\MegaMenuFrontend\Api\BottomBarLinkInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\BottomBarLinks;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the bottom bar of one printed menu is: its id, its classes and its label, its links with their addresses and
 * drawings
 *
 * The template of the bar receives one as `$view`. The bar is kept by the page cache for every visitor, so it prints
 * nothing that depends on who is looking: the place of the bag's number is printed empty, and the menu's script fills
 * it from what the browser knows of the visitor's cart.
 *
 * @api
 */
class MenuBottomBar implements ArgumentInterface
{
    /**
     * @param BottomBarLinks $links
     * @param PartIconDrawings $drawings The icons in outline
     * @param PartIconDrawings $chosenDrawings The icons filled, for the link that is chosen
     * @param ElementIds $ids
     * @param PrintedMenu $printed The print the bar belongs to
     * @param string $barFrom The class of the breakpoint the menu's bar starts at, which this bar gives way to; '' when
     *                        the store view's theme family has none
     */
    public function __construct(
        private readonly BottomBarLinks $links,
        private readonly PartIconDrawings $drawings,
        private readonly PartIconDrawings $chosenDrawings,
        private readonly ElementIds $ids,
        private readonly PrintedMenu $printed,
        private readonly string $barFrom = ''
    ) {
    }

    /**
     * Get the id of the bar
     *
     * @return string
     */
    public function getId(): string
    {
        return $this->ids->bottomBar($this->printed->code(), $this->printed->idSuffix());
    }

    /**
     * Get the classes of the bar
     *
     * @return string
     */
    public function getClasses(): string
    {
        return rtrim('mm mm__bottom ' . $this->barFrom);
    }

    /**
     * Get the identifier of the menu the bar belongs to, by which the menu's own accent reaches it
     *
     * @return string
     */
    public function getMenuCode(): string
    {
        return $this->printed->code();
    }

    /**
     * Get what names the bar to a screen reader
     *
     * @return string Translated
     */
    public function getLabel(): string
    {
        return (string)__('Shortcuts');
    }

    /**
     * Get the id of the menu's own bar of entries, which the link that opens the drawer controls
     *
     * @return string
     */
    public function getMenuBarId(): string
    {
        return $this->ids->bar($this->printed->code(), $this->printed->idSuffix());
    }

    /**
     * Get the links of the bar, in order
     *
     * @return list<BottomBarLinkInterface>
     */
    public function getLinks(): array
    {
        return $this->links->all();
    }

    /**
     * Get the address a link leads to, in the store view the menu is printed for
     *
     * @param BottomBarLinkInterface $link
     * @return string
     */
    public function getUrl(BottomBarLinkInterface $link): string
    {
        return $link->getUrl($this->printed->storeId());
    }

    /**
     * Get the drawing that stands before a link's label
     *
     * @param BottomBarLinkInterface $link
     * @return string SVG markup; '' when the link's icon has no drawing
     */
    public function getDrawing(BottomBarLinkInterface $link): string
    {
        return $this->drawings->of($link->getIcon());
    }

    /**
     * Get the drawing of a link's icon while the link is the chosen one: filled
     *
     * @param BottomBarLinkInterface $link
     * @return string SVG markup; the plain drawing for an icon that has no filled one
     */
    public function getChosenDrawing(BottomBarLinkInterface $link): string
    {
        $filled = $this->chosenDrawings->of($link->getIcon());

        return $filled === '' ? $this->getDrawing($link) : $filled;
    }
}
