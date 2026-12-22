<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles;

/**
 * The own design of a block: its heading, its links, and its box
 *
 * The heading's colour, size, weight and letters; the links' colour, their colour while hovered and their size, on
 * the links of the block's own lists and tiles alone, but for the colour, which the "All" link below them takes too;
 * the box's background, with the text on it turned light or back to the theme's, its padding on every side, its
 * corners, at most 24 px round, and a line above it, which brings 18 px of padding above when the block sets none. A
 * banner fills its box with a picture, so its corners are the banner's own.
 *
 * @phpstan-import-type Values from PartStylesInterface
 * @phpstan-import-type Place from PartStylesInterface
 */
class BlockStyles implements PartStylesInterface
{
    private const HEADING = '>.mm__title';
    private const LINKS = ' :is(.mm__links,.mm__tiles) .mm__link';
    private const ALL = '>.mm__more';
    private const BANNER = '>.mm__banner';
    private const BANNER_KIND = 'banner';
    private const ROUNDEST = 24;
    private const BELOW_A_LINE = 18;

    /**
     * @param DesignValues $values
     * @param CssRules $rules
     * @param Surfaces $surfaces
     */
    public function __construct(
        private readonly DesignValues $values,
        private readonly CssRules $rules,
        private readonly Surfaces $surfaces
    ) {
    }

    /**
     * @inheritDoc
     */
    public function rulesOf(string $part, array $values, array $place): array
    {
        $links = $this->values->record($values, 'l');
        $colour = $this->values->colour($links, 'c');
        $hover = $this->values->colour($links, 'ch');
        $box = $this->box($values, $place);
        $corners = $this->corners($values);
        $isBanner = $place['kind'] === self::BANNER_KIND;

        return $this->rules->written(
            $this->rules->important($part, $isBanner ? $box : [...$box, ...$corners]),
            $this->rules->important($part . self::BANNER, $isBanner ? $corners : []),
            $this->rules->important($part . self::HEADING, $this->heading($this->values->record($values, 'h'))),
            $this->rules->important($part . self::LINKS, $this->links($links)),
            $this->rules->important(
                $this->rules->hovered($part . self::LINKS),
                $hover === null ? [] : ['color:' . $hover]
            ),
            $this->rules->important($part . self::ALL, $colour === null ? [] : ['color:' . $colour])
        );
    }

    /**
     * The declarations of the box, but for its corners
     *
     * @param Values $values
     * @param Place $place
     * @return list<string>
     */
    private function box(array $values, array $place): array
    {
        $background = $this->values->colour($values, 'bg');
        $declarations = $this->surfaces->declarations($background, $place['ink'], $place['light']);
        $sides = $this->values->spacing($values, 'px');
        if ($sides !== null) {
            $declarations[] = 'padding:' . ($this->values->spacing($values, 'py') ?? $sides) . 'px ' . $sides . 'px';
        }
        if ($this->values->flag($values, 'line')) {
            $declarations[] = 'border-top:1px solid var(--mm-line)';
            if ($sides === null) {
                $declarations[] = 'padding-top:' . self::BELOW_A_LINE . 'px';
            }
        }

        return $declarations;
    }

    /**
     * The declaration of the corners
     *
     * @param Values $values
     * @return list<string>
     */
    private function corners(array $values): array
    {
        $corners = $this->values->corners($values, 'r');

        return $corners === null ? [] : ['border-radius:' . min($corners, self::ROUNDEST) . 'px'];
    }

    /**
     * The declarations of the heading
     *
     * @param array<string,mixed> $heading
     * @return list<string>
     */
    private function heading(array $heading): array
    {
        $colour = $this->values->colour($heading, 'c');

        return [
            ...($colour === null ? [] : ['color:' . $colour]),
            ...$this->rules->typography(
                $this->values->size($heading, 'fs'),
                $this->values->weight($heading, 'fw'),
                $this->values->letters($heading, 'tt')
            ),
        ];
    }

    /**
     * The declarations of the links
     *
     * @param array<string,mixed> $links
     * @return list<string>
     */
    private function links(array $links): array
    {
        $colour = $this->values->colour($links, 'c');

        return [
            ...($colour === null ? [] : ['color:' . $colour]),
            ...$this->rules->typography($this->values->size($links, 'fs'), null, null),
        ];
    }
}
