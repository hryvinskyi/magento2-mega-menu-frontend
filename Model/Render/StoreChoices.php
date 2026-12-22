<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\Locale\CurrencyInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Url\EncoderInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\ViewModel\SwitcherUrlProvider;

/**
 * The language and the currency the visitor reads the shop in, and the others they can change to
 *
 * A store of several store views is read in one of them, which its owner names for the visitor to pick; a store of one
 * store view has no such name to show, so its language names itself. A change brings the visitor back to the page they
 * were on. What the visitor reads the shop in is part of what the page cache varies pages by, so it can be printed
 * into a page.
 *
 * @phpstan-type Choice array{label: string, url: string, current: bool}
 */
class StoreChoices
{
    private const CURRENCY_ROUTE = 'directory/currency/switch';

    /**
     * @param StoreManagerInterface $stores
     * @param SwitcherUrlProvider $storeUrls
     * @param UrlInterface $urls
     * @param EncoderInterface $encoder
     * @param CurrencyInterface $currencyNames
     * @param ResolverInterface $locale
     */
    public function __construct(
        private readonly StoreManagerInterface $stores,
        private readonly SwitcherUrlProvider $storeUrls,
        private readonly UrlInterface $urls,
        private readonly EncoderInterface $encoder,
        private readonly CurrencyInterface $currencyNames,
        private readonly ResolverInterface $locale
    ) {
    }

    /**
     * Get what the visitor reads the shop in: the store view when there are several, or its language, in that language
     *
     * @return string
     */
    public function language(): string
    {
        $store = $this->store();
        if ($store !== null && count($this->views($store)) > 1) {
            return (string)$store->getName();
        }
        $locale = $this->locale->getLocale();
        $name = (string)\Locale::getDisplayLanguage($locale, $locale);

        return mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
    }

    /**
     * Get the code of the currency the visitor sees prices in
     *
     * @return string '' when the store view has none
     */
    public function currency(): string
    {
        return (string)$this->store()?->getCurrentCurrencyCode();
    }

    /**
     * Get the store views the visitor can read the shop in, in the order the shop keeps them
     *
     * @return list<Choice> Empty when there is nothing to choose
     */
    public function languages(): array
    {
        $current = $this->store();
        $views = $current === null ? [] : $this->views($current);
        if ($current === null || count($views) < 2) {
            return [];
        }

        return array_map(fn (Store $view): array => [
            'label' => (string)$view->getName(),
            'url' => $this->storeUrls->getTargetStoreRedirectUrl($view),
            'current' => (int)$view->getId() === (int)$current->getId(),
        ], $views);
    }

    /**
     * Get the currencies the visitor can see prices in: the store view's, each with a rate to turn a price by
     *
     * @return list<Choice> Empty when there is nothing to choose
     */
    public function currencies(): array
    {
        $store = $this->store();
        if ($store === null) {
            return [];
        }
        $base = $store->getBaseCurrency();
        $here = $this->encoder->encode($this->urls->getCurrentUrl());
        $choices = [];
        foreach ($store->getAvailableCurrencyCodes(true) as $code) {
            if (is_string($code) && (float)$base->getRate($code) > 0) {
                $choices[] = [
                    'label' => (string)__('%1 · %2', $code, $this->currencyNames->getCurrency($code)->getName()),
                    'url' => $this->urls->getUrl(
                        self::CURRENCY_ROUTE,
                        ['currency' => $code, ActionInterface::PARAM_NAME_URL_ENCODED => $here]
                    ),
                    'current' => $code === $this->currency(),
                ];
            }
        }

        return count($choices) > 1 ? $choices : [];
    }

    /**
     * The store view the page is read in
     *
     * @return Store|null
     */
    private function store(): ?Store
    {
        $store = $this->stores->getStore();

        return $store instanceof Store ? $store : null;
    }

    /**
     * The store views of the store a store view belongs to that a visitor can open, in order
     *
     * @param Store $store
     * @return list<Store>
     */
    private function views(Store $store): array
    {
        $group = (int)$store->getStoreGroupId();
        $views = [];
        foreach ($this->stores->getStores() as $view) {
            if ($view instanceof Store && $view->isActive() && (int)$view->getStoreGroupId() === $group) {
                $views[] = $view;
            }
        }
        usort($views, fn (Store $one, Store $other): int => $this->order($one) <=> $this->order($other));

        return $views;
    }

    /**
     * The place of a store view among the others
     *
     * @param Store $view
     * @return int
     */
    private function order(Store $view): int
    {
        $order = $view->getData('sort_order');

        return is_numeric($order) ? (int)$order : 0;
    }
}
