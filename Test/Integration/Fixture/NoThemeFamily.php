<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenu\Model\Storefront\ScriptAdapters;
use Hryvinskyi\MegaMenu\Model\Storefront\ThemeFamilies;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\AdapterBootstraps;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuCacheKey;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * A shop where no theme family is registered, so no store view has one
 *
 * `install()` empties the registry of theme families for the rest of the test; a test that installs it isolates the
 * application, so the next test starts with the families the modules register.
 */
class NoThemeFamily
{
    /**
     * Empty the registry of theme families
     *
     * @return void
     */
    public static function install(): void
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }
        $objects->configure([ThemeFamilies::class => ['arguments' => ['families' => []]]]);
        $built = [
            ThemeFamiliesInterface::class,
            ThemeFamilies::class,
            ScriptAdaptersInterface::class,
            ScriptAdapters::class,
            AdapterBootstraps::class,
            MenuCacheKey::class,
        ];
        foreach ($built as $type) {
            $objects->removeSharedInstance($type);
        }
    }
}
