<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

/**
 * The attributes of a picture of a menu's panel
 *
 * Every picture has its width and height, so the space it takes is known before it arrives and nothing moves, and
 * is decoded apart from the page. The file of twice the size is offered for dense screens when there is one; a
 * picture that waits for its panel is marked for lazy loading.
 */
class PictureAttributes
{
    /**
     * Get the attributes of a picture's element, in the order they are printed
     *
     * @param string $url The file of the shown size
     * @param string $url2x The file of twice that size; '' when there is none
     * @param int $width The shown width, in pixels
     * @param int $height The shown height, in pixels
     * @param string $alt
     * @param bool $lazy Whether the picture waits until its panel first opens
     * @return array<string, string> Attribute name → value, not yet escaped
     */
    public function of(string $url, string $url2x, int $width, int $height, string $alt, bool $lazy): array
    {
        return ['src' => $url]
            + ($url2x === '' ? [] : ['srcset' => $url2x . ' 2x'])
            + ['width' => (string)$width, 'height' => (string)$height, 'alt' => $alt]
            + ($lazy ? ['loading' => 'lazy'] : [])
            + ['decoding' => 'async'];
    }
}
