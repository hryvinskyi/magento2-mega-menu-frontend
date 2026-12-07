<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

/**
 * How one kind of block of a panel is printed
 *
 * Implementations fill a pool keyed by the kind. A kind with no renderer is not printed.
 *
 * The template receives three variables: `$view` (`BlockViewInterface`), what the parts inside a block are printed
 * from; `$part` (`Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface`), the written block; and
 * `$renderer`, this renderer, which prepares whatever its template needs beyond the written block. The template
 * prints the block's own heading when it has one, and prints nothing to leave the block out with its wrapper.
 *
 * @api
 */
interface BlockRendererInterface
{
    /**
     * Get the code of the block kind this renderer prints
     *
     * @return string
     */
    public function getKind(): string;

    /**
     * Get the template that prints a block of this kind
     *
     * @return string A template identifier, such as `Vendor_Module::file.phtml`
     */
    public function getTemplate(): string;

    /**
     * Whether what a block of this kind prints depends on who is looking
     *
     * The menu's cached copy is then kept per vary string of the HTTP context.
     *
     * @return bool
     */
    public function variesByCustomer(): bool;
}
