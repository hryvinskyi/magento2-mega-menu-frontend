<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * A theme family every theme belongs to, configured entirely by its constructor arguments
 *
 * Registered last in the registry of theme families, it is the family of any theme that no family asked before it
 * claims. Its code, name, breakpoints, the breakpoint its bar starts at and its default script adapter are
 * arguments of a virtual type, so another such family is a virtual type too. A bar that starts at a breakpoint the
 * family does not have is refused when the family is made.
 */
class FallbackThemeFamily implements ThemeFamilyInterface
{
    /**
     * @var array<string, int>
     */
    private readonly array $breakpoints;

    /**
     * @param string $code The family's code, which is also the name of its breakpoint set
     * @param string $label The family's name as an admin reads it, a phrase to translate
     * @param array<string,int|numeric-string> $breakpoints Breakpoint name → smallest width in pixels,
     *                                                     ascending; the container hands numbers over as text
     * @param string $barFrom The breakpoint from which the menu is a bar unless a menu says otherwise
     * @param string $defaultAdapter The code of the script adapter the family's themes use
     * @throws \InvalidArgumentException When the bar starts at a breakpoint the family does not have
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        array $breakpoints,
        private readonly string $barFrom,
        private readonly string $defaultAdapter
    ) {
        if (!array_key_exists($barFrom, $breakpoints)) {
            throw new \InvalidArgumentException(
                sprintf('The theme family "%s" has no breakpoint "%s" for its bar to start at.', $code, $barFrom)
            );
        }
        $this->breakpoints = array_map(static fn (int|string $width): int => (int)$width, $breakpoints);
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
    public function getDefaultAdapter(): string
    {
        return $this->defaultAdapter;
    }
}
