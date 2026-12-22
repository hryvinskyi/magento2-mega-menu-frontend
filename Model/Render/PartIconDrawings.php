<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Api\SvgIconRendererInterface;
use Psr\Log\LoggerInterface;

/**
 * The drawings of the icons the menu prints, found by the icon's name and its set
 *
 * An icon named without a set is the glyph of its name in the set these drawings are made from (`set`:
 * `material-symbols-outlined`, unless a module names another in `di.xml`; the filled drawings of the bottom bar have a
 * set of their own); a module adds such an icon by adding its glyph to that set. Where that set has no glyph of the
 * name, or another picture under it, `glyphs` says which of its glyphs the icon is. An icon named with its set is drawn
 * from that one by its own name, whatever set the others are drawn from.
 *
 * The drawing is a decorative SVG with the class `mm__icon` and the presentation attributes of its set, so a set of
 * filled shapes and a set of strokes stand side by side. Each icon is drawn once. An icon its set does not hold, and
 * every icon of a set that is not pooled or cannot be read, is drawn as nothing and logged: a page does not fail for an
 * icon.
 *
 * @api
 */
class PartIconDrawings
{
    /**
     * The class every drawing carries
     */
    private const ICON_CLASS = 'mm__icon';

    /**
     * The markup of each glyph drawn so far: set code → glyph name → markup
     *
     * @var array<string, array<string, string>>
     */
    private array $drawn = [];

    /**
     * @param SvgIconRendererInterface $icons
     * @param LoggerInterface $logger
     * @param string $set The code of the icon set an icon named without one is drawn from
     * @param array<string,array<string,string>> $glyphs The glyph such an icon is where a set does not hold it under
     *     its own name: set code → icon name → glyph name. Each set has its own names, since drawings made from
     *     another set may share this argument.
     */
    public function __construct(
        private readonly SvgIconRendererInterface $icons,
        private readonly LoggerInterface $logger,
        private readonly string $set = 'material-symbols-outlined',
        private readonly array $glyphs = []
    ) {
    }

    /**
     * Get the drawing of an icon
     *
     * @param string $name
     * @param string $set The code of its icon set; empty for the set the menu draws from
     * @return string The SVG markup; '' when the set cannot draw it
     */
    public function of(string $name, string $set = ''): string
    {
        if ($set !== '') {
            return $this->drawn($name, $set);
        }

        return $this->drawn($this->glyphs[$this->set][$name] ?? $name, $this->set);
    }

    /**
     * Get the drawing of a glyph, made when it is first asked for
     *
     * @param string $name
     * @param string $set
     * @return string
     */
    private function drawn(string $name, string $set): string
    {
        return $this->drawn[$set][$name] ??= $this->draw($name, $set);
    }

    /**
     * Draw a glyph, saying so when it cannot be drawn
     *
     * @param string $name
     * @param string $set
     * @return string
     */
    private function draw(string $name, string $set): string
    {
        try {
            $drawing = $this->icons->render($set, $name, self::ICON_CLASS);
            $reason = 'The icon set holds no glyph of this name.';
        } catch (UnknownIconSetException | InvalidGlyphDataException $fault) {
            $drawing = '';
            $reason = $fault->getMessage();
        }
        if ($drawing === '') {
            $this->logger->warning(
                'The menu has no drawing of an icon it prints.',
                ['icon' => $name, 'set' => $set, 'reason' => $reason]
            );
        }

        return $drawing;
    }
}
