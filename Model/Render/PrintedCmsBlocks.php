<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

/**
 * The CMS blocks whose content is being printed right now, each inside the one before it
 *
 * A CMS block can print a menu that shows this very block again: the second printing, inside the first, would never
 * end, so it prints nothing. A menu printed inside a block may therefore lack what it has anywhere else, which is why
 * its cached copy is kept apart by the blocks it stands in.
 */
class PrintedCmsBlocks
{
    /**
     * @var array<string, true>
     */
    private array $printing = [];

    /**
     * Print a CMS block of a store view, unless it is being printed already
     *
     * @param string $identifier
     * @param int $storeId
     * @param callable(): string $print
     * @return string What was printed; '' for a block inside itself
     */
    public function once(string $identifier, int $storeId, callable $print): string
    {
        $block = $storeId . ':' . $identifier;
        if (isset($this->printing[$block])) {
            return '';
        }
        $this->printing[$block] = true;
        try {
            return $print();
        } finally {
            unset($this->printing[$block]);
        }
    }

    /**
     * Get the blocks being printed, the same whichever stands in which
     *
     * @return list<string> Each a store view's id and an identifier
     */
    public function names(): array
    {
        $names = array_map(strval(...), array_keys($this->printing));
        sort($names);

        return $names;
    }
}
