<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Data\Storefront\BarTypeInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * A theme family every theme belongs to, configured entirely by its constructor arguments
 *
 * Registered last in the registry of theme families, it is the family of any theme that no family asked before it
 * claims. Its code, name, breakpoints, the breakpoint its bar starts at, the sentence that says both, its default
 * script adapter, its colours and its bar type are arguments of a virtual type, so another such family is a virtual
 * type too. A bar that starts at a breakpoint the family does not have, or a colour that is not six hex digits after
 * a #, is refused when the family is made.
 */
class FallbackThemeFamily implements ThemeFamilyInterface
{
    /**
     * @var array<string, int>
     */
    private readonly array $breakpoints;

    /**
     * @var array{ink: string, bar: string, panel: string, soft: string, accent: string}
     */
    private readonly array $colours;

    /**
     * @param string $code The family's code, which is also the name of its breakpoint set
     * @param string $label The family's name as an admin reads it, a phrase to translate
     * @param array<string,int|numeric-string> $breakpoints Breakpoint name → smallest width in pixels,
     *                                                     ascending; the container hands numbers over as text
     * @param string $barFrom The breakpoint from which the menu is a bar unless a menu says otherwise
     * @param string $breakpointsSentence What is said of the breakpoints, a phrase to translate: `%1` the store
     *                                    views, `%2` their breakpoints, `%3` where the bar starts
     * @param string $defaultAdapter The code of the script adapter the family's themes use
     * @param FamilyColours $palette Reads the colours below
     * @param array<array-key,mixed> $colours Colour name → `#rrggbb`: `ink`, `bar`, `panel`, `soft` and `accent`
     * @param BarTypeInterface $barType The font and the measures the family's storefront draws the bar with
     * @throws \InvalidArgumentException When the bar starts at a breakpoint the family does not have, or a colour is
     *     missing or is not `#rrggbb`
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        array $breakpoints,
        private readonly string $barFrom,
        private readonly string $breakpointsSentence,
        private readonly string $defaultAdapter,
        FamilyColours $palette,
        array $colours,
        private readonly BarTypeInterface $barType
    ) {
        if (!array_key_exists($barFrom, $breakpoints)) {
            throw new \InvalidArgumentException(
                sprintf('The theme family "%s" has no breakpoint "%s" for its bar to start at.', $code, $barFrom)
            );
        }
        $this->breakpoints = array_map(static fn (int|string $width): int => (int)$width, $breakpoints);
        $this->colours = $palette->read($code, $colours);
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__($this->label);
    }

    /**
     * Every theme belongs to this family
     *
     * @param ThemeInterface $theme
     * @return bool
     */
    public function matches(ThemeInterface $theme): bool
    {
        return true;
    }

    /**
     * @inheritDoc
     */
    public function getBreakpoints(): array
    {
        return $this->breakpoints;
    }

    /**
     * @inheritDoc
     */
    public function getBarFrom(): string
    {
        return $this->barFrom;
    }

    /**
     * @inheritDoc
     */
    public function describeBreakpoints(string $storeViews, string $breakpoints): string
    {
        return (string)__($this->breakpointsSentence, $storeViews, $breakpoints, $this->barFrom);
    }

    /**
     * @inheritDoc
     */
    public function getDefaultAdapter(): string
    {
        return $this->defaultAdapter;
    }

    /**
     * @inheritDoc
     */
    public function getColours(): array
    {
        return $this->colours;
    }

    /**
     * @inheritDoc
     */
    public function getBarType(): BarTypeInterface
    {
        return $this->barType;
    }
}
