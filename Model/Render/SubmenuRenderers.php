<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Api\SubmenuRendererInterface;

/**
 * The renderers of the kinds of submenu, found by the kind they print
 *
 * A module adds a kind with an item of the `renderers` argument. A kind no renderer prints keeps its control and a
 * panel with only its head, so the visitor can still reach the entry's own page from it.
 *
 * @api
 */
class SubmenuRenderers
{
    /**
     * @var array<string, SubmenuRendererInterface>
     */
    private array $byKind = [];

    /**
     * @param array<array-key,SubmenuRendererInterface> $renderers
     */
    public function __construct(array $renderers = [])
    {
        foreach ($renderers as $renderer) {
            $this->byKind[$renderer->getKind()] = $renderer;
        }
    }

    /**
     * Get the renderer of a kind of submenu
     *
     * @param string $kind
     * @return SubmenuRendererInterface|null Null when no renderer prints the kind
     */
    public function get(string $kind): ?SubmenuRendererInterface
    {
        return $this->byKind[$kind] ?? null;
    }
}
