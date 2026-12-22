<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Api;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;

/**
 * A kind of block that prints pictures, told by its renderer
 *
 * A renderer whose template prints pictures implements this beside `BlockRendererInterface` and gives the pictures
 * its template prints, no more and no fewer: what the pictures of a panel cost a visitor is worked out from them. The
 * pictures of a kind whose renderer does not implement it are not counted.
 *
 * @api
 */
interface PicturedBlockInterface
{
    /**
     * Get the pictures a block prints, in the order they are printed
     *
     * @param WrittenBlockInterface $part
     * @param BlockViewInterface $view
     * @return list<array<string, string>> For each, its attributes: name → value, not yet escaped
     */
    public function getPictures(WrittenBlockInterface $part, BlockViewInterface $view): array;
}
