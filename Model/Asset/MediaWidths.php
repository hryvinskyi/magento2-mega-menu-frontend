<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Asset;

/**
 * Changes the widths the media conditions of a style switch at
 *
 * A style names a breakpoint of 768 as `min-width:768px` from it up, and as `max-width:767.98px` below it. Only these
 * conditions are changed, all at once, so a width that takes another's place is not changed again; the rest of the
 * style stays as it is.
 */
class MediaWidths
{
    private const CONDITION = '/\((min|max)-width:(\s*)(\d+(?:\.\d+)?)px\s*\)/';
    private const BELOW = 0.02;

    /**
     * Get a style with other widths
     *
     * @param string $css
     * @param array<int,int> $changed Width the style has → width it gets, both in pixels
     * @return string
     */
    public function change(string $css, array $changed): string
    {
        $conditions = [];
        foreach ($changed as $from => $to) {
            $conditions['min' . $from] = (string)$to;
            $conditions['max' . $this->below($from)] = $this->below($to);
        }

        return (string)preg_replace_callback(
            self::CONDITION,
            static fn (array $found): string => isset($conditions[$found[1] . $found[3]])
                ? '(' . $found[1] . '-width:' . $found[2] . $conditions[$found[1] . $found[3]] . 'px)'
                : $found[0],
            $css
        );
    }

    /**
     * The last width below a breakpoint, as the styles write it
     *
     * @param int $width
     * @return string
     */
    private function below(int $width): string
    {
        return sprintf('%.2F', $width - self::BELOW);
    }
}
