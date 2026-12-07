<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

/**
 * One printing of a menu as the cache key sees it: the head, the visit's variant, the theme, the shop's settings
 * and the visitor's vary string; each test changes the values it is about
 */
class KeyScenario
{
    /**
     * @var int
     */
    public int $menuId = 7;
    /**
     * @var int
     */
    public int $storeId = 1;
    /**
     * @var string
     */
    public string $revision = 'a1b2c3d4e5f6';
    /**
     * @var string
     */
    public string $variant = '';
    /**
     * @var string
     */
    public string $theme = 'Vendor/theme';
    /**
     * Whether the page asks for the submenus apart from the menu
     *
     * @var bool
     */
    public bool $submenusApart = false;
    /**
     * @var string
     */
    public string $pictures = 'open';
    /**
     * @var string
     */
    public string $adapter = 'script';
    /**
     * @var int
     */
    public int $hoverDelay = 150;
    /**
     * @var string
     */
    public string $barFrom = 'm';
    /**
     * @var string
     */
    public string $varyString = 'a-visitor';
    /**
     * @var string
     */
    public string $idSuffix = '';

    /**
     * @var list<string>
     */
    public array $blockKinds = [];

    /**
     * Block kind → whether its renderer varies by customer
     *
     * @var array<string, bool>
     */
    public array $renderers = [];
}
