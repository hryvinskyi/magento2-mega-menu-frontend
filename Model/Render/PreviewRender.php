<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuForVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactoryInterface;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * A draft of a menu drawn as a visit of a store view sees it, for the page that shows the draft in the store view's
 * header and for the menu alone that page swaps in
 *
 * The visit the draft's display rules are asked about is the one an address names — its customer group and day, and
 * the page type, category and CMS page when it names a page type — and otherwise the plainest there is: no facts of
 * any page, the store view's default customer group, the store's today. The parts that visit is not shown are left
 * out of the drawing and listed, so that the screen showing it can say which of its parts are missing and why.
 *
 * The panels are drawn with the menu rather than fetched from the address a page of the storefront asks them from,
 * and the draft's own styles go with the drawing rather than through the published menu's stylesheet: the whole
 * menu is in one answer, and nothing of it is kept anywhere, since a draft changes while a person edits it. The page
 * prints those styles in a tag of its own; the menu alone answers them as text, which the page applies under its own
 * content security policy — a tag printed for another request carries that request's permission, which the page
 * would refuse.
 */
class PreviewRender
{
    /**
     * @param MenuForVisitInterface $menus
     * @param VisitFactoryInterface $visits
     * @param GroupManagementInterface $groups
     * @param PrintedViewsFactory $viewsFactory
     * @param InlineOwnStyles $ownStyles Prints the draft's own styles into the page, which links no stylesheet of the
     *                                   published menu
     * @param MenuOwnStyles $styles The draft's own styles as text, for the menu alone
     * @param ThemeFamiliesInterface $families
     */
    public function __construct(
        private readonly MenuForVisitInterface $menus,
        private readonly VisitFactoryInterface $visits,
        private readonly GroupManagementInterface $groups,
        private readonly PrintedViewsFactory $viewsFactory,
        private readonly InlineOwnStyles $ownStyles,
        private readonly MenuOwnStyles $styles,
        private readonly ThemeFamiliesInterface $families
    ) {
    }

    /**
     * Get what the templates of the page print a draft from, and the parts the visit is not shown
     *
     * @param WrittenMenuInterface $menu The draft, written for the store view
     * @param PreviewVisitInterface|null $as The visit an address names; null for the plainest one
     * @param int $storeId
     * @return array{views: PrintedViews, hidden: list<string>}
     */
    public function printOf(WrittenMenuInterface $menu, ?PreviewVisitInterface $as, int $storeId): array
    {
        $visit = $this->visitAs($as, $storeId);
        [$shown, $hidden] = $this->shownTo($visit, $menu);

        return ['views' => $this->viewsOf($shown, $visit), 'hidden' => $hidden];
    }

    /**
     * Get the menu alone, as text, and the parts the visit is not shown
     *
     * It is the markup of the `nav` and of the bottom bar, and the menu's own styles. The `nav` is the bar and its
     * panels and nothing around them: no styles, no stylesheet, nothing that starts a script — the page that swaps it
     * in has all of those already.
     *
     * @param WrittenMenuInterface $menu The draft, written for the store view
     * @param PreviewVisitInterface|null $as The visit an address names; null for the plainest one
     * @param int $storeId
     * @return array{nav: string, bottom: string, styles: string, hidden: list<string>} The bottom bar '' for a draft
     *         without one
     */
    public function fragmentOf(WrittenMenuInterface $menu, ?PreviewVisitInterface $as, int $storeId): array
    {
        $visit = $this->visitAs($as, $storeId);
        [$shown, $hidden] = $this->shownTo($visit, $menu);
        $views = $this->viewsOf($shown, $visit);

        return [
            'nav' => $views->nav()->renderNav($views->entries()),
            'bottom' => $views->nav()->renderBottomBar(),
            'styles' => $this->styles->of($shown, $this->families->ofStore($storeId)),
            'hidden' => $hidden,
        ];
    }

    /**
     * The draft as the visit sees it, and the parts it is not shown
     *
     * @param VisitInterface $visit
     * @param WrittenMenuInterface $menu
     * @return array{WrittenMenuInterface, list<string>}
     */
    private function shownTo(VisitInterface $visit, WrittenMenuInterface $menu): array
    {
        $variant = $this->menus->variantOf($menu->getHead(), $visit);

        return [$this->menus->prepare($menu, $variant), $variant->getHidden()];
    }

    /**
     * The view objects a draft is printed from
     *
     * @param WrittenMenuInterface $shown
     * @param VisitInterface $visit The visit it is printed for
     * @return PrintedViews
     */
    private function viewsOf(WrittenMenuInterface $shown, VisitInterface $visit): PrintedViews
    {
        return $this->viewsFactory->create([
            'ownStyles' => $this->ownStyles,
            'menu' => $shown,
            'idSuffix' => '',
            'submenusUrl' => '',
            'submenusKey' => '',
            'linksStylesheet' => true,
            'preview' => true,
            'customerGroupId' => $visit->getCustomerGroupId(),
        ]);
    }

    /**
     * The visit the draft's display rules are asked about
     *
     * @param PreviewVisitInterface|null $as The visit an address names; null for the plainest one
     * @param int $storeId
     * @return VisitInterface
     */
    private function visitAs(?PreviewVisitInterface $as, int $storeId): VisitInterface
    {
        if ($as === null) {
            return $this->visits->forNoPage($storeId, $this->defaultGroupOf($storeId));
        }
        if ($as->getPageType() === '') {
            return $this->visits->forNoPage($storeId, $as->getCustomerGroupId(), $as->getDate());
        }

        return $this->visits->forPage(
            $storeId,
            $as->getCustomerGroupId(),
            $as->getPageType(),
            $as->getCategoryId(),
            $as->getCmsPage(),
            $as->getDate()
        );
    }

    /**
     * The customer group a store view gives a customer of its own
     *
     * A store view that names none, or names one the shop no longer has, is read as the group of a visitor who has
     * not signed in: the render shows a menu rather than failing.
     *
     * @param int $storeId
     * @return int
     */
    private function defaultGroupOf(int $storeId): int
    {
        try {
            return (int)$this->groups->getDefaultGroup($storeId)->getId();
        } catch (LocalizedException) {
            return GroupInterface::NOT_LOGGED_IN_ID;
        }
    }
}
