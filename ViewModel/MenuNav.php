<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel;

use Hryvinskyi\MegaMenuFrontend\Api\ScriptStartInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ElementIds;
use Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuStyles;
use Hryvinskyi\MegaMenuFrontend\Model\Render\Partials;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedMenu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RootAttributes;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ScriptConfig;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ScriptInit;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the `nav` of one printed menu is: how it is named and labelled, what its Design says, the classes and
 * attributes it carries, its styles, the config its script reads and what starts that script
 *
 * The template of the menu receives one as `$view`; the template that starts the store view's script adapter
 * receives it as `$view` too, which reads it through `ScriptStartInterface`. It answers for the `nav` element
 * alone: what stands inside it is the entries' (`MenuEntries`).
 *
 * @api
 */
class MenuNav implements ScriptStartInterface, ArgumentInterface
{
    private const BAR_CLASSES = 'mm mm--align-';
    private const UPPERCASE = ' mm--caps';

    /**
     * @param MenuStyles $styles
     * @param ScriptConfig $scriptConfig
     * @param ScriptInit $scriptInit
     * @param RootAttributes $rootAttributes
     * @param FamilyPresentations $presentations
     * @param ElementIds $ids
     * @param Partials $partials
     * @param PrintedMenu $printed The print this `nav` belongs to
     */
    public function __construct(
        private readonly MenuStyles $styles,
        private readonly ScriptConfig $scriptConfig,
        private readonly ScriptInit $scriptInit,
        private readonly RootAttributes $rootAttributes,
        private readonly FamilyPresentations $presentations,
        private readonly ElementIds $ids,
        private readonly Partials $partials,
        private readonly PrintedMenu $printed
    ) {
    }

    /**
     * Get the menu's name, which labels its navigation
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->printed->name();
    }

    /**
     * @inheritDoc
     */
    public function getMenuCode(): string
    {
        return $this->printed->code();
    }

    /**
     * Get the classes of the `nav`: its alignment, its capitals and the breakpoint its bar starts at
     *
     * The styles are scoped by the breakpoint's class.
     *
     * @return string
     */
    public function getClasses(): string
    {
        $design = $this->printed->design();
        $barFrom = $this->styles->navClass($design, $this->printed->family());

        return self::BAR_CLASSES . $design->getAlign() . ($design->isUppercase() ? self::UPPERCASE : '')
            . ($barFrom === '' ? '' : ' ' . $barFrom);
    }

    /**
     * Get what opens a submenu on a wide screen: `hover` or `click`
     *
     * @return string
     */
    public function getTrigger(): string
    {
        return $this->printed->design()->getTrigger();
    }

    /**
     * Get how a submenu opens on a narrow screen: `drill` or `accordion`
     *
     * @return string
     */
    public function getMobile(): string
    {
        return $this->printed->design()->getMobile();
    }

    /**
     * Get how a submenu appears: `fade`, `shift` or `none`
     *
     * @return string
     */
    public function getAnimation(): string
    {
        return $this->printed->design()->getAnimation();
    }

    /**
     * Get the config the menu's script reads, as JSON that cannot close a script element
     *
     * @return string
     */
    public function getConfig(): string
    {
        return $this->scriptConfig->of(
            $this->printed->menu(),
            $this->printed->family(),
            $this->printed->submenusUrl(),
            $this->printed->submenusKey()
        );
    }

    /**
     * Whether the menu prints its own button and drawer: unless the theme family brings its own
     *
     * @return bool
     */
    public function hasBurger(): bool
    {
        $family = $this->printed->family();

        return $family === null || $this->presentations->ofFamily($family->getCode())?->ownsDrawer() !== true;
    }

    /**
     * Get the id of the bar
     *
     * @return string
     */
    public function getBarId(): string
    {
        return $this->ids->bar($this->printed->code(), $this->printed->idSuffix());
    }

    /**
     * Get the attributes the store view's script adapter needs on the `nav`
     *
     * @return array<string, string> Attribute name → value, not yet escaped; each name a plain attribute name that
     *                               the `nav` does not carry already
     */
    public function getRootAttributes(): array
    {
        $bootstrap = $this->printed->bootstrap();

        return $bootstrap === null ? [] : $this->rootAttributes->allowed($bootstrap->getRootAttributes());
    }

    /**
     * Render the menu's critical style, printed right before its `nav`
     *
     * @return string '' when the store view's theme family brings none
     */
    public function renderCriticalStyle(): string
    {
        return $this->styles->critical($this->printed->design(), $this->printed->family());
    }

    /**
     * Render the link to the full stylesheet, printed right after the `nav` of a print that links it itself
     *
     * @return string '' for a print whose page links it elsewhere, and when the family brings none
     */
    public function renderStylesheet(): string
    {
        return $this->printed->linksStylesheet() ? $this->styles->stylesheet($this->printed->family()) : '';
    }

    /**
     * Render what starts the store view's script adapter on the menu, printed after the `nav`
     *
     * @return string '' when the adapter starts nothing
     */
    public function renderBootstrap(): string
    {
        $template = $this->printed->bootstrap()?->getTemplate() ?? '';

        return $template === '' ? '' : $this->partials->render($template, ['view' => $this]);
    }

    /**
     * @inheritDoc
     */
    public function getScriptInit(string $component): string
    {
        return $this->scriptInit->of($this->printed->code(), $component);
    }
}
