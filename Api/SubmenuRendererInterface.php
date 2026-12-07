<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;

/**
 * How one kind of submenu is printed inside its panel
 *
 * Implementations fill a pool keyed by the submenu's kind. The panel itself, its control and its head ("Back" and
 * "All …") are printed for every kind; the renderer adds the panel's classes and the template of what follows the
 * head. A kind with no renderer prints its control and a panel that holds only its head.
 *
 * The template receives three variables: `$view` (`SubmenuViewInterface`), what stands inside the panel — the
 * columns of a panel or of a tab, and the ids of a tab and of the panel it shows; `$entry`
 * (`Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface`), the written entry whose submenu it prints; and
 * `$entries` (`EntryListInterface`), which prints one entry of a submenu that holds entries.
 *
 * @api
 */
interface SubmenuRendererInterface
{
    /**
     * Get the kind of submenu this renderer prints
     *
     * @return string One of the kinds of `WrittenSubmenuInterface`, or a kind another module writes
     */
    public function getKind(): string;

    /**
     * Get the template that prints a submenu of this kind after its panel's head
     *
     * @return string A template identifier, such as `Vendor_Module::file.phtml`
     */
    public function getTemplate(): string;

    /**
     * Get the classes the panel of a submenu of this kind carries besides `mm__panel`
     *
     * @param WrittenSubmenuInterface $submenu
     * @return string Space-separated; '' for none
     */
    public function getPanelClasses(WrittenSubmenuInterface $submenu): string;
}
