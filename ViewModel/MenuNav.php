<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel;

use Hryvinskyi\MegaMenuFrontend\Api\ScriptStartInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\ClickConfig;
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
 * attributes it carries, what opens it on a phone, its styles, the config its script reads and what starts that script
 *
 * The template of the menu receives one as `$view`; the template that starts the store view's script adapter
 * receives it as `$view` too, which reads it through `ScriptStartInterface`. It answers for the `nav` element
 * alone: what stands inside it is the entries' (`MenuEntries`).
 *
 * @api
 */
class MenuNav implements ScriptStartInterface, ArgumentInterface
{
    /**
     * The plain opener is there for every visitor: nothing starts the menu's script
     */
    public const OPENER_ALWAYS = 'always';

    /**
     * The plain opener is there only for a browser that runs no script
     */
    public const OPENER_WITHOUT_SCRIPT = 'noscript';

    private const BOTTOM_BAR_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/bottom-bar.phtml';
    private const OPENER_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/opener.phtml';
    private const NAV_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/nav.phtml';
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
     * @param MenuBottomBarFactory $bottomBars
     * @param ClickConfig $clicks
     * @param PrintedMenu $printed The print this `nav` belongs to
     * @param bool $preview Whether the page needs critical styles for every bar breakpoint
     */
    public function __construct(
        private readonly MenuStyles $styles,
        private readonly ScriptConfig $scriptConfig,
        private readonly ScriptInit $scriptInit,
        private readonly RootAttributes $rootAttributes,
        private readonly FamilyPresentations $presentations,
        private readonly ElementIds $ids,
        private readonly Partials $partials,
        private readonly MenuBottomBarFactory $bottomBars,
        private readonly ClickConfig $clicks,
        private readonly PrintedMenu $printed,
        private readonly bool $preview = false
    ) {
    }

    /**
     * Get the name that labels the menu's navigation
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
     * Get who needs the plain opener: the control of the platform's own that opens the menu on a phone with no script
     *
     * The screen that shows a draft's render runs the menu's script whatever its visitors' browsers do, so a render
     * has the opener only when nothing starts the script.
     *
     * @return string One of the `OPENER_…` constants; '' when no plain opener is printed
     */
    public function getPlainOpener(): string
    {
        if ($this->bootstrapTemplate() === '') {
            return self::OPENER_ALWAYS;
        }

        return $this->preview ? '' : self::OPENER_WITHOUT_SCRIPT;
    }

    /**
     * Render the plain opener
     *
     * @return string
     */
    public function renderPlainOpener(): string
    {
        return $this->partials->render(self::OPENER_TEMPLATE, ['view' => $this]);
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

        if ($bootstrap === null) {
            return [];
        }
        $attributes = $this->rootAttributes->allowed($bootstrap->getRootAttributes());
        if (!$this->preview) {
            $attributes += $this->clicks->attributes($this->printed->menu()->getHead());
        }

        return $attributes;
    }

    /**
     * Render the `nav` element: the bar, its entries and their panels, with nothing around them
     *
     * The page of a menu prints it between the menu's styles and what starts its script; the menu alone that a render
     * of a draft swaps in is this and nothing more, since the page it is swapped into has the rest already.
     *
     * @param MenuEntries $entries What the entries of this print are printed from
     * @return string
     */
    public function renderNav(MenuEntries $entries): string
    {
        return $this->partials->render(self::NAV_TEMPLATE, ['view' => $this, 'entries' => $entries]);
    }

    /**
     * Render the bottom bar of a menu whose Design asks for one, a `nav` of its own
     *
     * It is fixed to the foot of the screen, over the page, so it is printed outside the header, whose own layers would
     * put it under the page.
     *
     * @return string '' for a menu without a bottom bar
     */
    public function renderBottomBar(): string
    {
        if (!$this->printed->design()->hasBottomBar()) {
            return '';
        }

        return $this->partials->render(
            self::BOTTOM_BAR_TEMPLATE,
            ['view' => $this->bottomBars->create([
                'printed' => $this->printed,
                'barFrom' => $this->styles->navClass($this->printed->design(), $this->printed->family()),
            ])]
        );
    }

    /**
     * Render the bottom bar right after the `nav` it belongs to
     *
     * A menu placed by hand prints its own there, since nothing else on its page knows of it. The bottom bar of the
     * header's menu, and of a draft's render, stands at the end of the page, in a block of its own.
     *
     * @return string '' for a menu whose bottom bar stands elsewhere, and for one without a bottom bar
     */
    public function renderBottomBarBeside(): string
    {
        return $this->preview || $this->printed->isInHeader() ? '' : $this->renderBottomBar();
    }

    /**
     * Render the menu's critical style, printed right before its `nav`
     *
     * @return string '' when the store view's theme family brings none
     */
    public function renderCriticalStyle(): string
    {
        if ($this->preview) {
            return $this->styles->previewCritical($this->printed->family());
        }

        return $this->styles->critical($this->printed->design(), $this->printed->family());
    }

    /**
     * Render what brings the menu's own styles — its accent and its parts' own designs — printed right before its
     * `nav`, beside the critical style
     *
     * @return string '' when the menu has nothing of its own to style
     */
    public function renderOwnStyles(): string
    {
        return $this->printed->ownStyles();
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
        $template = $this->bootstrapTemplate();

        return $template === '' ? '' : $this->partials->render($template, ['view' => $this]);
    }

    /**
     * @inheritDoc
     */
    public function getScriptInit(string $component): string
    {
        return $this->scriptInit->of($this->printed->code(), $component);
    }

    /**
     * The template that starts the store view's script adapter
     *
     * @return string '' when nothing starts it
     */
    private function bootstrapTemplate(): string
    {
        return $this->printed->bootstrap()?->getTemplate() ?? '';
    }
}
