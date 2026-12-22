<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenu\Model\Storefront\ScriptAdapters;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdaptersInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\AdapterBootstraps;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuCacheKey;
use Hryvinskyi\MegaMenuFrontend\Model\Storefront\ConfiguredScriptAdapter;
use Hryvinskyi\MegaMenuFrontend\Model\Render\TemplateAdapterBootstrap;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\ObjectManager;

/**
 * A script adapter of the test's own, registered the way a module registers one: an adapter with its code, and a
 * bootstrap that starts nothing and asks for the attributes the test gives on the menu's `nav`
 *
 * It is the only adapter registered for the rest of the test; a test that installs it names it in the setting
 * and isolates the application, so the next test starts without it.
 */
class TrialAdapter
{
    public const CODE = 'trial';

    /**
     * Register the adapter and its bootstrap
     *
     * @param array<string, string> $rootAttributes Attribute name → value the bootstrap asks for on the `nav`
     * @return void
     */
    public static function install(array $rootAttributes): void
    {
        $objects = Bootstrap::getObjectManager();
        if (!$objects instanceof ObjectManager) {
            throw new \LogicException('The test application has no test object manager.');
        }
        $objects->configure([
            'MegaMenuTrialScriptAdapter' => [
                'type' => ConfiguredScriptAdapter::class,
                'arguments' => ['code' => self::CODE, 'label' => 'Trial', 'nameInSentence' => 'the trial script'],
            ],
            'MegaMenuTrialAdapterBootstrap' => [
                'type' => TemplateAdapterBootstrap::class,
                'arguments' => ['template' => '', 'rootAttributes' => $rootAttributes],
            ],
            ScriptAdapters::class => [
                'arguments' => ['adapters' => [self::CODE => ['instance' => 'MegaMenuTrialScriptAdapter']]],
            ],
            AdapterBootstraps::class => [
                'arguments' => ['bootstraps' => [self::CODE => ['instance' => 'MegaMenuTrialAdapterBootstrap']]],
            ],
        ]);
        $built = [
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
