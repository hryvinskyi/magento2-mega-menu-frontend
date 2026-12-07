<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Api\AdapterBootstrapInterface;

/**
 * The facts of one printing of one menu, each found once
 *
 * One of these is made per print, by its generated factory, and the view objects of that print share it, so every
 * answer that holds for the whole print has one home: which menu is printed and for which store view, the suffix
 * its element ids carry, whether its panels are printed empty and where the page then asks the submenus from, the
 * store view's theme family and script adapter, whether its pictures wait until their panel first opens, and the
 * phrases that name an entry, translated once with their placeholder kept so a menu of many entries creates no
 * phrase per entry.
 */
class PrintedMenu
{
    /**
     * @var bool
     */
    private bool $familyResolved = false;

    /**
     * @var ThemeFamilyInterface|null
     */
    private ?ThemeFamilyInterface $family = null;

    /**
     * @var bool
     */
    private bool $bootstrapResolved = false;

    /**
     * @var AdapterBootstrapInterface|null
     */
    private ?AdapterBootstrapInterface $bootstrap = null;

    /**
     * @var bool|null
     */
    private ?bool $picturesWait = null;

    /**
     * The phrases that name an entry, translated, with `%1` where the title goes
     *
     * @var array{show: string, hide: string, all: string}|null
     */
    private ?array $phrases = null;

    /**
     * @param ThemeFamiliesInterface $families
     * @param AdapterBootstraps $bootstraps
     * @param PictureLoading $pictureLoading
     * @param WrittenMenuInterface $menu The menu as the visit is shown it
     * @param string $idSuffix The suffix of this print's element ids; '' for none
     * @param string $submenusUrl The address the page asks the submenus from; '' when they are printed here
     * @param string $submenusKey The key the page's script keeps the submenus it is answered with under
     * @param bool $linksStylesheet Whether the print links the full stylesheet itself, right after its `nav`: a menu
     *                              placed by hand does, since nothing else on its page knows of it; the header's menu
     *                              leaves it to the end of the page
     */
    public function __construct(
        private readonly ThemeFamiliesInterface $families,
        private readonly AdapterBootstraps $bootstraps,
        private readonly PictureLoading $pictureLoading,
        private readonly WrittenMenuInterface $menu,
        private readonly string $idSuffix = '',
        private readonly string $submenusUrl = '',
        private readonly string $submenusKey = '',
        private readonly bool $linksStylesheet = false
    ) {
    }

    /**
     * Get the menu printed, as the visit is shown it
     *
     * @return WrittenMenuInterface
     */
    public function menu(): WrittenMenuInterface
    {
        return $this->menu;
    }

    /**
     * Get the entries of the bar
     *
     * @return list<WrittenEntryInterface>
     */
    public function entries(): array
    {
        return $this->menu->getEntries();
    }

    /**
     * Get the menu's Design, which says how its submenus open and look
     *
     * @return MenuDesignInterface
     */
    public function design(): MenuDesignInterface
    {
        return $this->menu->getDesign();
    }

    /**
     * Get the menu's name, which labels its navigation
     *
     * @return string
     */
    public function name(): string
    {
        return $this->menu->getName();
    }

    /**
     * Get the menu's identifier
     *
     * @return string
     */
    public function code(): string
    {
        return $this->menu->getHead()->getCode();
    }

    /**
     * Get the store view the menu is printed for
     *
     * @return int
     */
    public function storeId(): int
    {
        return $this->menu->getHead()->getStoreId();
    }

    /**
     * Get the suffix this print's element ids carry
     *
     * @return string '' for none
     */
    public function idSuffix(): string
    {
        return $this->idSuffix;
    }

    /**
     * Get the address the page asks the submenus from
     *
     * @return string '' when they are printed with the menu
     */
    public function submenusUrl(): string
    {
        return $this->submenusUrl;
    }

    /**
     * Get the key the page's script keeps the submenus it is answered with under
     *
     * @return string '' when they are printed with the menu
     */
    public function submenusKey(): string
    {
        return $this->submenusKey;
    }

    /**
     * Whether the panels of the bar are printed empty, for the page's script to fill with the submenus it asks for
     *
     * @return bool
     */
    public function panelsAreEmpty(): bool
    {
        return $this->submenusUrl !== '';
    }

    /**
     * Whether this print links the full stylesheet itself, right after its `nav`
     *
     * @return bool
     */
    public function linksStylesheet(): bool
    {
        return $this->linksStylesheet;
    }

    /**
     * Get the theme family of the menu's store view, found once
     *
     * @return ThemeFamilyInterface|null Null when the store view has none
     */
    public function family(): ?ThemeFamilyInterface
    {
        if (!$this->familyResolved) {
            $this->familyResolved = true;
            $this->family = $this->families->ofStore($this->storeId());
        }

        return $this->family;
    }

    /**
     * Get what starts the store view's script adapter, found once
     *
     * @return AdapterBootstrapInterface|null Null when the store view's adapter starts nothing
     */
    public function bootstrap(): ?AdapterBootstrapInterface
    {
        if (!$this->bootstrapResolved) {
            $this->bootstrapResolved = true;
            $this->bootstrap = $this->bootstraps->ofStore($this->storeId());
        }

        return $this->bootstrap;
    }

    /**
     * Whether the pictures of this menu's panels wait until their panel first opens, found once
     *
     * @return bool
     */
    public function picturesWait(): bool
    {
        return $this->picturesWait ??= $this->pictureLoading->isLazy($this->menu->getHead());
    }

    /**
     * Get what the control of a closed submenu reads to a screen reader
     *
     * @param string $title The entry's title
     * @return string
     */
    public function showText(string $title): string
    {
        return $this->phrase('show', $title);
    }

    /**
     * Get what the control of an open submenu reads to a screen reader
     *
     * @param string $title The entry's title
     * @return string
     */
    public function hideText(string $title): string
    {
        return $this->phrase('hide', $title);
    }

    /**
     * Get the text of a link that leads to an entry's own target
     *
     * @param string $title The entry's title
     * @return string
     */
    public function allText(string $title): string
    {
        return $this->phrase('all', $title);
    }

    /**
     * A phrase with an entry's title in it
     *
     * The phrases are translated once per print, with their placeholder kept, and the title is put in for each
     * entry: a menu of many entries creates no phrase object per entry.
     *
     * @param 'show'|'hide'|'all' $name
     * @param string $title
     * @return string
     */
    private function phrase(string $name, string $title): string
    {
        $this->phrases ??= [
            'show' => (string)__('Show %1 submenu'),
            'hide' => (string)__('Hide %1 submenu'),
            'all' => (string)__('All %1'),
        ];

        return strtr($this->phrases[$name], ['%1' => $title]);
    }
}
