<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\BarTypeFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Storefront\BarTypeInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuCacheKey;
use Magento\Framework\View\Design\ThemeInterface;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * A theme family of the test's own, matching every theme, whose presentation brings the theme's own drawer
 *
 * `install()` makes it the family of every store view for the rest of the test; a test that installs it isolates
 * the application, so the next test starts without it.
 */
class TrialFamily implements ThemeFamilyInterface
{
    public const CODE = 'trial';
    public const BREAKPOINTS = ['narrow' => 0, 'wide' => 900, 'wider' => 1200];
    public const BAR_FROM = 'wide';

    /**
     * @param array<string, int> $breakpoints Breakpoint name → smallest width in pixels, ascending
     * @param string $barFrom
     */
    public function __construct(
        private readonly array $breakpoints = self::BREAKPOINTS,
        private readonly string $barFrom = self::BAR_FROM
    ) {
    }

    /**
     * Make this family the family of every store view, and its presentation the one that owns the drawer
     *
     * @param array<string, int> $breakpoints The family's breakpoints, name → smallest width in pixels, ascending
     * @param string $barFrom The breakpoint from which the menu is a bar
     * @return void
     */
    public static function install(array $breakpoints = self::BREAKPOINTS, string $barFrom = self::BAR_FROM): void
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }
        $objects->configure([
            'preferences' => [ThemeFamiliesInterface::class => TrialFamilies::class],
            self::class => ['arguments' => ['breakpoints' => $breakpoints, 'barFrom' => $barFrom]],
            FamilyPresentations::class => [
                'arguments' => ['presentations' => [self::CODE => ['instance' => TrialPresentation::class]]],
            ],
        ]);
        $built = [
            ThemeFamiliesInterface::class,
            TrialFamilies::class,
            self::class,
            FamilyPresentations::class,
            MenuCacheKey::class,
        ];
        foreach ($built as $type) {
            $objects->removeSharedInstance($type);
        }
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return 'Trial';
    }

    /**
     * @inheritDoc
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
        return sprintf('%s: %s; a bar from %s.', $storeViews, $breakpoints, $this->barFrom);
    }

    /**
     * @inheritDoc
     */
    public function getDefaultAdapter(): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function getColours(): array
    {
        return ['ink' => '#333333', 'bar' => '#ffffff', 'panel' => '#ffffff', 'soft' => '#6d6d6d', 'accent' => '#c4281c'];
    }

    /**
     * @inheritDoc
     */
    public function getBarType(): BarTypeInterface
    {
        return new BarTypeFake();
    }
}
