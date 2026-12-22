<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ContrastInterface;

/**
 * The text that reads on a part's background
 *
 * Text a part did not colour takes whichever of the theme's ink and white contrasts more with the background behind
 * it. Where white is chosen the text is light: the part's text, its softer headings and its lines turn light with
 * it, the text of a badge, which stands on the ink, turns to the part's background, and a part with a light
 * background inside it turns them all back to the theme's. A part without a background of its own has the background
 * of what stands behind it.
 */
class Surfaces
{
    private const WHITE = '#ffffff';
    private const LIGHT = [
        '--mm-ink:' . self::WHITE,
        'color:' . self::WHITE,
        '--mm-soft:#d8d2c8',
        '--mm-line:rgba(255,255,255,.24)',
    ];
    private const THEME = [
        '--mm-ink:var(--mm-theme-ink)',
        'color:var(--mm-theme-ink)',
        '--mm-soft:var(--mm-theme-soft)',
        '--mm-line:var(--mm-theme-line)',
        '--mm-ground:var(--mm-panel-bg)',
    ];

    /**
     * @param ContrastInterface $contrast
     */
    public function __construct(
        private readonly ContrastInterface $contrast
    ) {
    }

    /**
     * Get the colour of text a part did not colour, on its background
     *
     * @param string $background `#rrggbb`
     * @param string $ink The theme's ink, `#rrggbb`
     * @return string The ink or white
     */
    public function textOn(string $background, string $ink): string
    {
        return $this->contrast->best($background, $ink, self::WHITE);
    }

    /**
     * Whether the text on a part is light
     *
     * @param string|null $background The part's own background; null when it has none
     * @param string $ink The theme's ink, `#rrggbb`
     * @param bool $behind Whether the text on what stands behind the part is light
     * @return bool
     */
    public function isLight(?string $background, string $ink, bool $behind): bool
    {
        return $background === null ? $behind : $this->textOn($background, $ink) === self::WHITE;
    }

    /**
     * Get the declarations of a part's own background and of the text on it
     *
     * The text turns light on a dark background, and back to the theme's on a light one inside a dark part.
     *
     * @param string|null $background `#rrggbb`; null when the part has none
     * @param string $ink The theme's ink, `#rrggbb`
     * @param bool $behind Whether the text on what stands behind the part is light
     * @return list<string> Empty for a part without a background of its own
     */
    public function declarations(?string $background, string $ink, bool $behind): array
    {
        if ($background === null) {
            return [];
        }
        $own = ['background-color:' . $background];
        $light = $this->isLight($background, $ink, $behind);
        if ($behind === $light) {
            return $own;
        }

        return [...$own, ...($light ? [...self::LIGHT, '--mm-ground:' . $background] : self::THEME)];
    }
}
