<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Data\Storefront\BarTypeInterface;

/**
 * A family's bar type, configured entirely by its constructor arguments
 *
 * Each family's bar type is a virtual type with the values its style sheets and theme set: the font, the two marks,
 * and the measures by name. The container hands numbers over as text, and they are read as numbers. A bar type no
 * bar could be drawn with cannot be made: no font family, a measure missing or not a number, a width or a gap below
 * 0, a size of 0 or below, or a weight that is not a whole number from 1 to 1000. A letter-spacing may be below 0.
 */
class BarType implements BarTypeInterface
{
    private const LIGHTEST = 1;
    private const HEAVIEST = 1000;

    private readonly int $weight;
    private readonly float $size;
    private readonly float $capsSize;
    private readonly float $letterSpacing;
    private readonly float $capsLetterSpacing;
    private readonly float $gap;
    private readonly float $toggleWidth;
    private readonly float $openMarkGap;
    private readonly float $outsideMarkGap;
    private readonly float $badgeBase;
    private readonly float $badgeSize;
    private readonly int $badgeWeight;
    private readonly float $badgeLetterSpacing;
    private readonly float $maxWidth;
    private readonly float $sideRoom;

    /**
     * @param string $fontFamily The font family the bar is drawn in, as CSS names it
     * @param string $fontFile The theme's file of the bar's font at its weight; empty for the visitor's own fonts
     * @param string $openMark The mark after the title of an entry whose submenu opens on a click
     * @param string $outsideMark The mark after the title of a link to another site
     * @param array<array-key, mixed> $measures Name → number, in pixels unless named a letter-spacing (in ems) or a
     *     weight: `weight`, `size`, `capsSize`, `letterSpacing`, `capsLetterSpacing`, `gap`, `toggleWidth`,
     *     `openMarkGap`, `outsideMarkGap`, `badgeBase`, `badgeSize`, `badgeWeight`, `badgeLetterSpacing`,
     *     `maxWidth` and `sideRoom`, each as `BarTypeInterface` describes its getter
     * @throws \InvalidArgumentException When a value is one no bar could be drawn with
     */
    public function __construct(
        private readonly string $fontFamily,
        private readonly string $fontFile,
        private readonly string $openMark,
        private readonly string $outsideMark,
        array $measures
    ) {
        if (trim($fontFamily) === '') {
            throw new \InvalidArgumentException('A bar type needs the font family its bar is drawn in.');
        }
        $this->weight = $this->weight($measures, 'weight');
        $this->size = $this->size($measures, 'size');
        $this->capsSize = $this->size($measures, 'capsSize');
        $this->letterSpacing = $this->number($measures, 'letterSpacing');
        $this->capsLetterSpacing = $this->number($measures, 'capsLetterSpacing');
        $this->gap = $this->width($measures, 'gap');
        $this->toggleWidth = $this->width($measures, 'toggleWidth');
        $this->openMarkGap = $this->width($measures, 'openMarkGap');
        $this->outsideMarkGap = $this->width($measures, 'outsideMarkGap');
        $this->badgeBase = $this->width($measures, 'badgeBase');
        $this->badgeSize = $this->size($measures, 'badgeSize');
        $this->badgeWeight = $this->weight($measures, 'badgeWeight');
        $this->badgeLetterSpacing = $this->number($measures, 'badgeLetterSpacing');
        $this->maxWidth = $this->size($measures, 'maxWidth');
        $this->sideRoom = $this->width($measures, 'sideRoom');
    }

    /**
     * @inheritDoc
     */
    public function getFontFamily(): string
    {
        return $this->fontFamily;
    }

    /**
     * @inheritDoc
     */
    public function getFontFile(): string
    {
        return $this->fontFile;
    }

    /**
     * @inheritDoc
     */
    public function getWeight(): int
    {
        return $this->weight;
    }

    /**
     * @inheritDoc
     */
    public function getSize(): float
    {
        return $this->size;
    }

    /**
     * @inheritDoc
     */
    public function getCapsSize(): float
    {
        return $this->capsSize;
    }

    /**
     * @inheritDoc
     */
    public function getLetterSpacing(): float
    {
        return $this->letterSpacing;
    }

    /**
     * @inheritDoc
     */
    public function getCapsLetterSpacing(): float
    {
        return $this->capsLetterSpacing;
    }

    /**
     * @inheritDoc
     */
    public function getGap(): float
    {
        return $this->gap;
    }

    /**
     * @inheritDoc
     */
    public function getToggleWidth(): float
    {
        return $this->toggleWidth;
    }

    /**
     * @inheritDoc
     */
    public function getOpenMark(): string
    {
        return $this->openMark;
    }

    /**
     * @inheritDoc
     */
    public function getOpenMarkGap(): float
    {
        return $this->openMarkGap;
    }

    /**
     * @inheritDoc
     */
    public function getOutsideMark(): string
    {
        return $this->outsideMark;
    }

    /**
     * @inheritDoc
     */
    public function getOutsideMarkGap(): float
    {
        return $this->outsideMarkGap;
    }

    /**
     * @inheritDoc
     */
    public function getBadgeBase(): float
    {
        return $this->badgeBase;
    }

    /**
     * @inheritDoc
     */
    public function getBadgeSize(): float
    {
        return $this->badgeSize;
    }

    /**
     * @inheritDoc
     */
    public function getBadgeWeight(): int
    {
        return $this->badgeWeight;
    }

    /**
     * @inheritDoc
     */
    public function getBadgeLetterSpacing(): float
    {
        return $this->badgeLetterSpacing;
    }

    /**
     * @inheritDoc
     */
    public function getMaxWidth(): float
    {
        return $this->maxWidth;
    }

    /**
     * @inheritDoc
     */
    public function getSideRoom(): float
    {
        return $this->sideRoom;
    }

    /**
     * A measure as a number, read from text when the container hands it over so
     *
     * @param array<array-key, mixed> $measures
     * @param string $name
     * @return float
     * @throws \InvalidArgumentException When the measure is missing or is not a number
     */
    private function number(array $measures, string $name): float
    {
        if (!array_key_exists($name, $measures)) {
            throw new \InvalidArgumentException(sprintf('A bar type needs the measure "%s".', $name));
        }
        $value = $measures[$name];
        if (!is_int($value) && !is_float($value) && !(is_string($value) && is_numeric($value))) {
            throw new \InvalidArgumentException(sprintf('A bar type needs the measure "%s" as a number.', $name));
        }

        return (float)$value;
    }

    /**
     * A width or a gap: a number of pixels not below 0
     *
     * @param array<array-key, mixed> $measures
     * @param string $name
     * @return float
     * @throws \InvalidArgumentException When the measure is missing, is not a number, or is below 0
     */
    private function width(array $measures, string $name): float
    {
        $width = $this->number($measures, $name);
        if ($width < 0) {
            throw new \InvalidArgumentException(
                sprintf('A bar type needs the measure "%s" as a number of pixels not below 0; it has %s.', $name, $width)
            );
        }

        return $width;
    }

    /**
     * A size: a number of pixels above 0
     *
     * @param array<array-key, mixed> $measures
     * @param string $name
     * @return float
     * @throws \InvalidArgumentException When the measure is missing, is not a number, or is not above 0
     */
    private function size(array $measures, string $name): float
    {
        $size = $this->number($measures, $name);
        if ($size <= 0) {
            throw new \InvalidArgumentException(
                sprintf('A bar type needs the measure "%s" as a number of pixels above 0; it has %s.', $name, $size)
            );
        }

        return $size;
    }

    /**
     * A font weight: a whole number from 1 to 1000
     *
     * @param array<array-key, mixed> $measures
     * @param string $name
     * @return int
     * @throws \InvalidArgumentException When the measure is missing or is not such a number
     */
    private function weight(array $measures, string $name): int
    {
        $weight = $this->number($measures, $name);
        if ($weight !== floor($weight) || $weight < self::LIGHTEST || $weight > self::HEAVIEST) {
            throw new \InvalidArgumentException(sprintf(
                'A bar type needs the measure "%s" as a whole number from %d to %d; it has %s.',
                $name,
                self::LIGHTEST,
                self::HEAVIEST,
                $weight
            ));
        }

        return (int)$weight;
    }
}
