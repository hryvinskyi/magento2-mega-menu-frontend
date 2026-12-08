<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\DraftMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuForVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactoryInterface;
use Magento\Customer\Api\Data\GroupInterface;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The render of the draft the address of the request in progress asks for
 *
 * The menu comes from the address alone; the store view is the one the request resolved to, and an address signed
 * for another store view is answered by nothing — so the catalogue's names, the addresses of its categories, its
 * theme family and its script adapter are that store view's throughout, as they are for a visitor of it.
 *
 * The visit the draft's display rules are asked about is the plainest there is: no facts of any page, and the
 * store view's default customer group. A render for a chosen visit is a screen of its own and does not exist yet.
 *
 * Reading the draft writes nothing: no stored menu, no stale mark, no cached page thrown away. The panels are
 * printed with the menu rather than fetched from the address a page of the storefront asks them from, so one
 * answer holds the whole menu, and nothing of it is kept anywhere: a draft changes while a person edits it.
 * Declared not shared, so that each render reads the request in progress.
 */
class PreviewAnswer
{
    /**
     * @var bool
     */
    private bool $askedFound = false;

    /**
     * The menu the address names and the origin of the document that shows the render; null when it names none
     *
     * @var array{int, string}|null
     */
    private ?array $asked = null;

    /**
     * @var bool
     */
    private bool $resolved = false;

    /**
     * @var PrintedViews|null
     */
    private ?PrintedViews $views = null;

    /**
     * @param RequestInterface $request
     * @param RenderedRequest $rendered
     * @param PreviewAddress $address
     * @param MenuSwitchInterface $config
     * @param DraftMenuInterface $drafts
     * @param MenuForVisitInterface $menus
     * @param VisitFactoryInterface $visits
     * @param GroupManagementInterface $groups
     * @param PrintedViewsFactory $viewsFactory
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RenderedRequest $rendered,
        private readonly PreviewAddress $address,
        private readonly MenuSwitchInterface $config,
        private readonly DraftMenuInterface $drafts,
        private readonly MenuForVisitInterface $menus,
        private readonly VisitFactoryInterface $visits,
        private readonly GroupManagementInterface $groups,
        private readonly PrintedViewsFactory $viewsFactory
    ) {
    }

    /**
     * Whether the address is one a screen of this installation wrote for the store view being answered
     *
     * Finding out costs a hash and nothing else: no menu is read and nothing is rendered.
     *
     * @return bool
     */
    public function isAddressed(): bool
    {
        return $this->asked() !== null;
    }

    /**
     * Get the origin of the document that shows the render, which the render tells what is done in the menu
     *
     * It is one of the signed facts of the address, so a render answers one origin and no other, whoever asks for
     * it: a screen cannot be told what happened in a render it is not showing.
     *
     * @return string|null Null when the address names no origin, which is every address this installation did not
     *         sign
     */
    public function editorOrigin(): ?string
    {
        $asked = $this->asked();

        return $asked === null ? null : $asked[1];
    }

    /**
     * Get the view objects the templates print the draft from
     *
     * @return PrintedViews|null Null when the address names no menu, and when the menu is switched off in the
     *         store view the address names
     * @throws NoSuchEntityException When the menu the address names, or its draft, went away after the address was
     *         written — which a screen that wrote the address for a menu it had open cannot ask for, and which is
     *         therefore left to fail rather than drawn as a store view that shows no menu
     * @throws \JsonException When a text of the draft cannot be encoded
     */
    public function views(): ?PrintedViews
    {
        if ($this->resolved) {
            return $this->views;
        }
        $this->resolved = true;
        $asked = $this->asked();
        $storeId = $this->rendered->storeId();
        if ($asked === null || !$this->config->isEnabled($storeId)) {
            return null;
        }
        [$menuId] = $asked;
        $menu = $this->drafts->menuOf($menuId, $storeId);
        $variant = $this->menus->variantOf(
            $menu->getHead(),
            $this->visits->forNoPage($storeId, $this->defaultGroupOf($storeId))
        );

        return $this->views = $this->viewsFactory->create([
            'menu' => $this->menus->prepare($menu, $variant),
            'idSuffix' => '',
            'submenusUrl' => '',
            'submenusKey' => '',
            'linksStylesheet' => true,
        ]);
    }

    /**
     * What the address names, read once
     *
     * @return array{int, string}|null The menu and the origin of the document that shows the render; null when the
     *         address names nothing
     */
    private function asked(): ?array
    {
        if (!$this->askedFound) {
            $this->askedFound = true;
            $this->asked = $this->address->askedOf($this->request, $this->rendered->storeId());
        }

        return $this->asked;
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
