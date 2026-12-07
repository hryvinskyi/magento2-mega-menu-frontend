<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel\Block;

use Hryvinskyi\MegaMenuFrontend\Api\BlockRendererInterface;

/**
 * A kind of block whose template prints the written block as it is, needing nothing more than the block and the
 * menu's view model
 *
 * Its kind and template are arguments in `etc/di.xml`. The renderers of kinds that need something prepared for their
 * template extend it with what they prepare; what is printed is the same for every visitor.
 */
class TemplateBlockRenderer implements BlockRendererInterface
{
    /**
     * @param string $kind
     * @param string $template
     */
    public function __construct(
        private readonly string $kind,
        private readonly string $template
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
    public function variesByCustomer(): bool
    {
        return false;
    }
}
