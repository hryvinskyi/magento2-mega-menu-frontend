<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuForVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * One printing of one menu: which menu, for which visit and variant, under which key and tags
 *
 * Each menu block has its own, created by the generated factory with the identifier the block names ('' for the
 * header's menu) and the block's name; the answer that serves a page its submenus has one too, given the page its
 * address names. The head and the variant are resolved once, on first use; the written document is read only when
 * the menu is printed, which the block cache skips when it holds a copy. Where the submenus go is decided once per
 * printing, and the tags, the cache key, the config and the panels all follow that one answer.
 */
class MenuState
{
    private const CACHE_LIFETIME = 86400;

    /**
     * @var bool
     */
    private bool $resolved = false;

    /**
     * @var WrittenHeadInterface|null
     */
    private ?WrittenHeadInterface $head = null;

    /**
     * @var VariantInterface|null
     */
    private ?VariantInterface $variant = null;

    /**
     * @var bool
     */
    private bool $menuRead = false;

    /**
     * @var WrittenMenuInterface|null
     */
    private ?WrittenMenuInterface $menu = null;

    /**
     * @var PrintedViews|null
     */
    private ?PrintedViews $views = null;

    /**
     * The address the page asks the submenus from, '' when they are printed with the menu; null until found
     *
     * @var string|null
     */
    private ?string $submenusAddress = null;

    /**
     * @param MenuSwitchInterface $config
     * @param WrittenMenuProviderInterface $provider
     * @param VisitFactoryInterface $visits
     * @param MenuForVisitInterface $menus
     * @param RenderedRequest $request
     * @param MenuCacheKey $cacheKey
     * @param MenuTags $tags
     * @param FragmentLifetime $lifetime
     * @param CurrentPageMark $currentPage
     * @param ElementIds $ids
     * @param PrintedViewsFactory $viewsFactory
     * @param PrintedPageInterface $page The page the menu is printed for
     * @param SubmenusKey $submenusKey
     * @param ClickConfig $clicks
     * @param string $menuCode The identifier of a menu placed by hand; '' for the header's menu
     * @param string $blockName The name of the block that prints the menu, or of the print whose submenus are
     *                          answered
     */
    public function __construct(
        private readonly MenuSwitchInterface $config,
        private readonly WrittenMenuProviderInterface $provider,
        private readonly VisitFactoryInterface $visits,
        private readonly MenuForVisitInterface $menus,
        private readonly RenderedRequest $request,
        private readonly MenuCacheKey $cacheKey,
        private readonly MenuTags $tags,
        private readonly FragmentLifetime $lifetime,
        private readonly CurrentPageMark $currentPage,
        private readonly ElementIds $ids,
        private readonly PrintedViewsFactory $viewsFactory,
        private readonly PrintedPageInterface $page,
        private readonly SubmenusKey $submenusKey,
        private readonly ClickConfig $clicks,
        private readonly string $menuCode = '',
        private readonly string $blockName = ''
    ) {
    }

    /**
     * Get the head of the menu printed
     *
     * @return WrittenHeadInterface|null Null when the module is off in the store view or no such menu is live
     */
    public function head(): ?WrittenHeadInterface
    {
        $this->resolve();

        return $this->head;
    }

    /**
     * Get the menu as the visit is shown it
     *
     * @return WrittenMenuInterface|null Null when nothing is printed
     */
    public function menu(): ?WrittenMenuInterface
    {
        if (!$this->menuRead) {
            $this->menuRead = true;
            $this->menu = $this->prepared();
        }

        return $this->menu;
    }

    /**
     * Get the view objects the templates print the menu from
     *
     * @return PrintedViews|null Null when nothing is printed
     */
    public function views(): ?PrintedViews
    {
        $menu = $this->menu();
        if ($menu !== null && $this->views === null) {
            $address = $this->submenusAddress();
            $this->views = $this->viewsFactory->create([
                'menu' => $menu,
                'idSuffix' => $this->idSuffix(),
                'submenusUrl' => $address,
                'submenusKey' => $address === '' ? '' : $this->submenusKey(),
                'linksStylesheet' => $this->menuCode !== '',
                'inHeader' => $this->menuCode === '',
                'customerGroupId' => $this->request->customerGroupId(),
            ]);
        }

        return $this->views;
    }

    /**
     * Get how long a printed copy is cached
     *
     * @return int|null Seconds; null when nothing is printed
     */
    public function cacheLifetime(): ?int
    {
        return $this->head() === null ? null : self::CACHE_LIFETIME;
    }

    /**
     * Get the parts of the key a printed copy is cached under
     *
     * @return list<string> Empty when nothing is printed
     */
    public function cacheKey(): array
    {
        $head = $this->head();
        if ($head === null || $this->variant === null) {
            return [];
        }

        $key = $this->cacheKey->of(
            $head,
            $this->variant,
            $this->request->theme(),
            $this->request->varyString(),
            $this->idSuffix(),
            $this->submenusAddress() !== ''
        );
        $key[] = $this->clicks->cacheKey($head->getStoreId());

        return $key;
    }

    /**
     * Get the cache tags of what is printed
     *
     * @return list<string>
     */
    public function tags(): array
    {
        $head = $this->head();

        return $head === null ? [] : $this->tags->of($head, $this->submenusAddress() === '');
    }

    /**
     * Get the lifetime of the menu as a fragment of its own under a page cache that includes fragments
     *
     * @return int|null Null when the menu is written into the page
     */
    public function fragmentLifetime(): ?int
    {
        $head = $this->head();

        return $head === null ? null : $this->lifetime->of($this->menuCode === '', $head->hasPageRules());
    }

    /**
     * Mark the link to the page being viewed in a printed copy
     *
     * @param string $html
     * @return string
     */
    public function marked(string $html): string
    {
        return $this->currentPage->mark(
            $html,
            $this->currentPage->targetOf($this->request->categoryId(), $this->request->cmsPage())
        );
    }

    /**
     * The suffix of this print's element ids
     *
     * @return string
     */
    private function idSuffix(): string
    {
        return $this->ids->suffix($this->menuCode, $this->blockName);
    }

    /**
     * The address the page asks the submenus from, found once
     *
     * @return string '' when the submenus are printed with the menu, and when nothing is printed
     */
    private function submenusAddress(): string
    {
        if ($this->submenusAddress === null) {
            $head = $this->head();
            $this->submenusAddress = $head === null
                ? ''
                : $this->page->submenusAddress($head, $this->ids->printName($this->menuCode, $this->blockName));
        }

        return $this->submenusAddress;
    }

    /**
     * The key under which the browser keeps the submenus it is answered with
     *
     * @return string
     */
    private function submenusKey(): string
    {
        $head = $this->head();

        return $head === null || $this->variant === null
            ? ''
            : $this->submenusKey->of($head, $this->variant->getKey(), $this->request->varyString());
    }

    /**
     * Find the head and work out the variant, once
     *
     * @return void
     */
    private function resolve(): void
    {
        if ($this->resolved) {
            return;
        }
        $this->resolved = true;
        $storeId = $this->request->storeId();
        if (!$this->config->isEnabled($storeId)) {
            return;
        }
        $this->head = $this->page->head($this->menuCode, $storeId);
        if ($this->head !== null) {
            $this->variant = $this->menus->variantOf($this->head, $this->visitFor($this->head));
        }
    }

    /**
     * The visit the menu's rules are asked about: facts of the page only when a rule asks about the page
     *
     * @param WrittenHeadInterface $head
     * @return VisitInterface
     */
    private function visitFor(WrittenHeadInterface $head): VisitInterface
    {
        $storeId = $head->getStoreId();
        $customerGroupId = $this->request->customerGroupId();
        return $head->hasPageRules()
            ? $this->page->visit($storeId, $customerGroupId)
            : $this->visits->forNoPage($storeId, $customerGroupId);
    }

    /**
     * The written menu without what the variant hides
     *
     * @return WrittenMenuInterface|null Null when nothing is printed, or the written menu went away after its head
     *                                   was read
     */
    private function prepared(): ?WrittenMenuInterface
    {
        $head = $this->head();
        if ($head === null || $this->variant === null) {
            return null;
        }
        try {
            return $this->menus->prepare($this->provider->menuOf($head), $this->variant);
        } catch (NoSuchEntityException) {
            return null;
        }
    }
}
