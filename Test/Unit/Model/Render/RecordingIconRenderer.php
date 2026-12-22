<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\Icons\Api\Exception\InvalidGlyphDataException;
use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Api\SvgIconRendererInterface;

/**
 * Prints the glyphs a test gives, by set and name, as `<svg class="…">name</svg>`, and records every glyph asked for
 *
 * A set it does not hold fails as an unpooled set does; a set mapped to `false` fails as one whose data cannot be read.
 */
class RecordingIconRenderer implements SvgIconRendererInterface
{
    /**
     * Each glyph asked for, as `set/name/class/label`
     *
     * @var list<string>
     */
    public array $asked = [];

    /**
     * @param array<string, list<string>|false> $sets Set code → the names it holds, or false for unreadable data
     */
    public function __construct(private readonly array $sets)
    {
    }

    /**
     * @inheritDoc
     */
    public function render(string $setCode, string $name, string $class = '', string $label = ''): string
    {
        $this->asked[] = $setCode . '/' . $name . '/' . $class . '/' . $label;
        $names = $this->sets[$setCode] ?? throw new UnknownIconSetException(sprintf('No set "%s".', $setCode));
        if ($names === false) {
            throw new InvalidGlyphDataException(sprintf('The set "%s" cannot be read.', $setCode));
        }

        return in_array($name, $names, true) ? sprintf('<svg class="%s">%s</svg>', $class, $name) : '';
    }
}
