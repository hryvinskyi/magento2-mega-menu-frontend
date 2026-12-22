<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

/**
 * How much a visitor downloads for a picture
 */
interface PictureBytesInterface
{
    /**
     * Get what a picture weighs, or an estimate while its file is not made yet
     *
     * @param string $url The address it is printed with
     * @param int $width The width of the file, in pixels; 0 when it is not known
     * @param int $height The height of the file, in pixels; 0 when it is not known
     * @param int $storeId The store view that prints it
     * @return int 0 for a picture that cannot be weighed
     */
    public function of(string $url, int $width, int $height, int $storeId): int;
}
