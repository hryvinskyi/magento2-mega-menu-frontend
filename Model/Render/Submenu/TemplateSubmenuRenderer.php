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
 * A kind of submenu printed by one template inside a panel of fixed classes
 *
 * Each kind is a virtual type of this class in `etc/di.xml` with its kind, template and panel classes.
 */
class TemplateSubmenuRenderer implements SubmenuRendererInterface
{
    /**
     * @param string $kind
     * @param string $template
     * @param string $panelClasses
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
        return $this->panelClasses;
    }
}
