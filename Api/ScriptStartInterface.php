<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

/**
 * What the template that starts a script adapter on a printed menu reads
 *
 * The template of a bootstrap (`AdapterBootstrapInterface::getTemplate()`) receives one as `$view`: the menu's
 * identifier, which names the menu's `nav` within the page, and the init block of the platform's script library
 * for an adapter started that way. A bootstrap that needs neither reads nothing.
 *
 * @api
 */
interface ScriptStartInterface
{
    /**
     * Get the identifier of the menu being printed, which its `nav` carries as `data-mm`
     *
     * @return string
     */
    public function getMenuCode(): string;

    /**
     * Get the JSON of an init block of the platform's script library that starts a script on this menu's `nav`
     *
     * @param string $component The script's module id
     * @return string JSON that cannot close a script element
     */
    public function getScriptInit(string $component): string;
}
