<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\App\RequestInterface;

/**
 * The printing of the submenus the address of the request in progress asks for
 *
 * The menu, the print and the page come from the address alone; who is answered — the store view, the customer
 * group, the currency — comes from the HTTP context, the value the page cache varies its copies by, so nothing in
 * the address can ask for another visitor's submenus. Declared not shared, so that each answer reads the request in
 * progress.
 */
class SubmenusAnswer
{
    /**
     * @param RequestInterface $request
     * @param SubmenusAddress $address
     * @param MenuStateFactory $states
     * @param AddressedPage $page
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly SubmenusAddress $address,
        private readonly MenuStateFactory $states,
        private readonly AddressedPage $page
    ) {
    }

    /**
     * Get the printing of the submenus the address asks for
     *
     * Each call gives a printing of its own; the head it finds is read once for the request.
     *
     * @return MenuState|null Null when the address names no menu
     */
    public function state(): ?MenuState
    {
        $menuCode = $this->address->codeOf($this->request);

        return $menuCode === null ? null : $this->states->create([
            'menuCode' => $menuCode,
            'blockName' => $this->address->printNameOf($this->request),
            'page' => $this->page,
        ]);
    }

    /**
     * Whether the address names a menu written for the store view, with the module on there
     *
     * Finding out writes no menu and purges no cache.
     *
     * @return bool
     */
    public function isAnswered(): bool
    {
        return $this->state()?->head() !== null;
    }
}
