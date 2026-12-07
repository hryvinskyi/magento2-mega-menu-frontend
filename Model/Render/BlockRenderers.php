<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Api\BlockRendererInterface;

/**
 * The renderers of the kinds of block a panel holds, found by the kind they print
 *
 * A module adds a kind with an item of the `renderers` argument. A kind no renderer prints is not printed, so it
 * changes nothing a visitor sees.
 *
 * @api
 */
class BlockRenderers
{
    /**
     * @var array<string, BlockRendererInterface>
     */
    private array $byKind = [];

    /**
     * @param array<array-key,BlockRendererInterface> $renderers
     */
    public function __construct(array $renderers = [])
    {
        foreach ($renderers as $renderer) {
            $this->byKind[$renderer->getKind()] = $renderer;
        }
    }

    /**
     * Get the renderer of a block kind
     *
     * @param string $kind
     * @return BlockRendererInterface|null Null when no renderer prints the kind
     */
    public function get(string $kind): ?BlockRendererInterface
    {
        return $this->byKind[$kind] ?? null;
    }

    /**
     * Whether a block of one of these kinds prints something that depends on who is looking
     *
     * @param list<string> $kinds
     * @return bool
     */
    public function varyByCustomer(array $kinds): bool
    {
        foreach ($kinds as $kind) {
            if ($this->get($kind)?->variesByCustomer() === true) {
                return true;
            }
        }

        return false;
    }
}
