<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles;

/**
 * The own design of a column, on the column itself
 *
 * Its background, with the text on it turned light or back to the theme's; its padding on every side, the space
 * between its blocks, its corners, at most 24 px round, and a line before it, which brings 24 px of padding at that
 * side when the column sets none.
 *
 * @phpstan-import-type Values from PartStylesInterface
 * @phpstan-import-type Place from PartStylesInterface
 */
class ColumnStyles implements PartStylesInterface
{
    private const ROUNDEST = 24;
    private const BESIDE_A_LINE = 24;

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
        $background = $this->values->colour($values, 'bg');
        $declarations = $this->surfaces->declarations($background, $place['ink'], $place['light']);
        $sides = $this->values->spacing($values, 'px');
        if ($sides !== null) {
            $declarations[] = 'padding:' . ($this->values->spacing($values, 'py') ?? $sides) . 'px ' . $sides . 'px';
        }
        $gap = $this->values->spacing($values, 'gap');
        if ($gap !== null) {
            $declarations[] = 'gap:' . $gap . 'px';
        }
        $corners = $this->values->corners($values, 'r');
        if ($corners !== null) {
            $declarations[] = 'border-radius:' . min($corners, self::ROUNDEST) . 'px';
        }
        if ($this->values->flag($values, 'line')) {
            $declarations[] = 'border-inline-start:1px solid var(--mm-line)';
            if ($sides === null) {
                $declarations[] = 'padding-inline-start:' . self::BESIDE_A_LINE . 'px';
            }
        }

        return $this->rules->written($this->rules->important($part, $declarations));
    }
}
