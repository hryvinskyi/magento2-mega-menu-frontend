<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;

/**
 * A banner: its picture, the kicker above its heading and the call to action below it, in its tone
 *
 * The banner's heading is the written block's title, printed inside the banner rather than above it.
 */
class BannerRenderer extends TemplateBlockRenderer
{
    private const BANNER = 'mm__banner';
    private const TONE = 'tone';

    /**
     * Get the classes of the banner: its tone as a modifier
     *
     * @param WrittenBlockInterface $part
     * @return string
     */
    public function getClasses(WrittenBlockInterface $part): string
    {
        $tone = $this->text($part, self::TONE);

        return $tone === '' ? self::BANNER : self::BANNER . ' ' . self::BANNER . '--' . $tone;
    }

    /**
     * Get the line above the banner's heading
     *
     * @param WrittenBlockInterface $part
     * @return string '' for none
     */
    public function getKicker(WrittenBlockInterface $part): string
    {
        return $this->text($part, 'kicker');
    }

    /**
     * Get the call to action below the banner's heading
     *
     * @param WrittenBlockInterface $part
     * @return string '' for none
     */
    public function getCallToAction(WrittenBlockInterface $part): string
    {
        return $this->text($part, 'cta');
    }

    /**
     * A text value of the banner
     *
     * @param WrittenBlockInterface $part
     * @param string $key
     * @return string
     */
    private function text(WrittenBlockInterface $part, string $key): string
    {
        $value = $part->getValues()[$key] ?? '';

        return is_string($value) ? $value : '';
    }
}
