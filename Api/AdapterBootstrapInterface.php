<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

/**
 * How one script adapter is started for a printed menu
 *
 * Implementations fill a pool whose item names are the adapters' codes. A module that adds an adapter registers its
 * bootstrap there and touches no file of this module.
 *
 * @api
 */
interface AdapterBootstrapInterface
{
    /**
     * Get the template that starts the script for one menu, printed right after the menu's `nav`
     *
     * The template receives one variable, `$view` (`ScriptStartInterface`): the menu's identifier, which names its
     * `nav` within the page, and the init block of the platform's script library.
     *
     * @return string A template id; '' starts nothing
     */
    public function getTemplate(): string;

    /**
     * Get the attributes the adapter needs on the menu's `nav`
     *
     * A name is printed only when it is a plain attribute name (letters, digits, `-`, `:`, `.`, `@`) and none the
     * menu prints itself; a value is printed escaped.
     *
     * @return array<string, string> Attribute name → value
     */
    public function getRootAttributes(): array;
}
