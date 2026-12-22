<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RenderedRequest;
use Hryvinskyi\MegaMenuFrontend\Model\Render\StoreChoices;
use Magento\Customer\Model\Url as CustomerUrls;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What stands at the foot of the menu's drawer: the way to the visitor's account or to signing in, and the language and
 * the currency they read the shop in, with the others they can change to
 *
 * It is printed into the page rather than with the menu, whose print is kept for every visitor. Each fact it states is
 * one the page cache varies pages by, so a kept page is right for whoever it is answered to.
 *
 * @phpstan-import-type Choice from StoreChoices
 */
class DrawerFoot implements ArgumentInterface
{
    /**
     * @param RenderedRequest $request
     * @param CustomerUrls $customerUrls
     * @param StoreChoices $choices
     * @param PartIconDrawings $drawings
     */
    public function __construct(
        private readonly RenderedRequest $request,
        private readonly CustomerUrls $customerUrls,
        private readonly StoreChoices $choices,
        private readonly PartIconDrawings $drawings
    ) {
    }

    /**
     * Get the text of the link to the visitor's account, or to signing in
     *
     * @return string Translated
     */
    public function getAccountLabel(): string
    {
        return $this->request->isSignedIn() ? (string)__('Account') : (string)__('Sign in');
    }

    /**
     * Get the address of the visitor's account, or of the page to sign in on
     *
     * @return string
     */
    public function getAccountUrl(): string
    {
        return $this->request->isSignedIn()
            ? (string)$this->customerUrls->getAccountUrl()
            : (string)$this->customerUrls->getLoginUrl();
    }

    /**
     * Get the language and the currency the visitor reads the shop in, on one line
     *
     * @return string
     */
    public function getLocaleText(): string
    {
        $currency = $this->choices->currency();

        return $currency === ''
            ? $this->choices->language()
            : (string)__('%1 · %2', $this->choices->language(), $currency);
    }

    /**
     * Get the lists the visitor can choose from; a list with nothing to choose is left out
     *
     * @return list<array{code: string, label: string, choices: non-empty-list<Choice>}>
     */
    public function getLists(): array
    {
        $lists = [];
        $languages = $this->choices->languages();
        if ($languages !== []) {
            $lists[] = ['code' => 'language', 'label' => (string)__('Language'), 'choices' => $languages];
        }
        $currencies = $this->choices->currencies();
        if ($currencies !== []) {
            $lists[] = ['code' => 'currency', 'label' => (string)__('Currency'), 'choices' => $currencies];
        }

        return $lists;
    }

    /**
     * Get the drawing that stands before a line of the foot
     *
     * @param string $icon
     * @return string SVG markup; '' when the menu's icon set cannot draw it
     */
    public function getDrawing(string $icon): string
    {
        return $this->drawings->of($icon);
    }
}
