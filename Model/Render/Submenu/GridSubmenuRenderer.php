<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\Submenu;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuFrontend\Api\SubmenuRendererInterface;

/**
 * A kind of submenu laid on the twelve-column grid, printed by one template, as wide as its content or as the page
 *
 * Each kind is a virtual type of this class in `etc/di.xml` with its kind, template and panel class.
 */
class GridSubmenuRenderer implements SubmenuRendererInterface
{
    private const FULL_WIDTH = 'mm__panel--full';

    /**
     * @param string $kind
     * @param string $template
     * @param string $panelClasses The classes every panel of the kind carries
     */
    public function __construct(
        private readonly string $kind,
        private readonly string $template,
        private readonly string $panelClasses
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getTemplate(): string
    {
        return $this->template;
    }

    /**
     * @inheritDoc
     */
    public function getPanelClasses(WrittenSubmenuInterface $submenu): string
    {
        return $submenu->isFullWidth() ? $this->panelClasses . ' ' . self::FULL_WIDTH : $this->panelClasses;
    }
}
