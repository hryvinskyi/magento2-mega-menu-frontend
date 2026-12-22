<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * The render of the draft the address of the request in progress asks for
 *
 * The menu comes from the address alone; the store view is the one the request resolved to, and an address signed
 * for another store view is answered by nothing — so the catalogue's names, the addresses of its categories, its
 * theme family and its script adapter are that store view's throughout, as they are for a visitor of it.
 *
 * The draft drawn is the one on the editor's screen when the address carries the token it is kept under, so that a
 * full load of the render shows what is being edited and never the saved draft first; without a token it is the
 * saved draft. A token that is no longer live draws the saved draft, and the render says so to its script, which
 * tells the screen. The visit it is drawn as is the one the address names, as the render source reads it.
 *
 * The header and script share one result until the request ends. Replacing the token between the two blocks
 * cannot change which parts the script reports as hidden or whether the draft had expired.
 */
class PreviewAnswer implements ResetAfterRequestInterface
{
    /**
     * @var bool
     */
    private bool $askedFound = false;

    /**
     * The menu the address names, the origin of the document that shows the render and the visit it is rendered as;
     * null when it names none
     *
     * @var array{int, string, PreviewVisitInterface|null}|null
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
     * The parts the render's visit is not shown
     *
     * @var list<string>
     */
    private array $hidden = [];

    /**
     * Whether the address asked for a kept draft that is no longer live
     *
     * @var bool
     */
    private bool $expired = false;

    /**
     * @param RequestInterface $request
     * @param RenderedRequest $rendered
     * @param PreviewAddress $address
     * @param MenuSwitchInterface $config
     * @param PreviewedMenus $drafts
     * @param PreviewRender $render
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RenderedRequest $rendered,
        private readonly PreviewAddress $address,
        private readonly MenuSwitchInterface $config,
        private readonly PreviewedMenus $drafts,
        private readonly PreviewRender $render
    ) {
    }

    /**
     * @inheritDoc
     */
    public function _resetState(): void
    {
        $this->askedFound = false;
        $this->asked = null;
        $this->resolved = false;
        $this->views = null;
        $this->hidden = [];
        $this->expired = false;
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
        [$menuId, , $visit] = $asked;
        $menu = $this->drafts->menuOf($this->address->draftOf($this->request), $menuId, $storeId);
        if ($menu === null) {
            $this->expired = true;
            $menu = $this->drafts->savedOf($menuId, $storeId);
        }
        $print = $this->render->printOf($menu, $visit, $storeId);
        $this->hidden = $print['hidden'];

        return $this->views = $print['views'];
    }

    /**
     * Get the parts the render's visit is not shown, which the render leaves out
     *
     * @return list<string> Their identifiers, sorted; none when the address names no menu, or the menu is switched
     *         off in the store view the address names
     * @throws NoSuchEntityException When the menu the address names, or its draft, went away after the address was
     *         written
     * @throws \JsonException When a text of the draft cannot be encoded
     */
    public function hiddenParts(): array
    {
        $this->views();

        return $this->hidden;
    }

    /**
     * Whether the address asked for a draft on the editor's screen that is no longer kept, so the saved draft is drawn
     *
     * @return bool
     * @throws NoSuchEntityException When the menu the address names, or its draft, went away after the address was
     *         written
     * @throws \JsonException When a text of the draft cannot be encoded
     */
    public function isExpired(): bool
    {
        $this->views();

        return $this->expired;
    }

    /**
     * Get the address the render's script fetches the menu alone from, to swap in a newer draft
     *
     * @return string|null Null when the address names nothing this installation signed
     */
    public function fragmentAddress(): ?string
    {
        return $this->address->fragmentOf($this->request, $this->rendered->storeId());
    }

    /**
     * What the address names, read once
     *
     * @return array{int, string, PreviewVisitInterface|null}|null The menu, the origin of the document that shows the
     *         render and the visit it is rendered as; null when the address names nothing
     */
    private function asked(): ?array
    {
        if (!$this->askedFound) {
            $this->askedFound = true;
            $this->asked = $this->address->askedOf($this->request, $this->rendered->storeId());
        }

        return $this->asked;
    }
}
