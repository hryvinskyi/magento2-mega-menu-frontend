<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles;

/**
 * The own design of an entry: on its title, its title while hovered, and the panel it opens from the bar
 *
 * A colour of the entry's own, without a background, colours the control beside its title too, which stands outside
 * the title; beside a box the control keeps the bar's colour, since it stands on the bar. Text the entry did not
 * colour, on a background of its own, takes whichever of the theme's ink and white reads better, unless the entry is
 * highlighted and keeps the accent; a colour the entry set is never changed. An item of the bar with a background, on
 * hover or always, is a box: padding of 8 px above and below and 12 px at the sides unless it sets its own, its
 * corners, and a ring round it in place of the underline while its submenu is open; the bar reads those from
 * properties the entry sets, since a drawer lays its items out another way. An entry of a list sets its padding at the
 * sides directly. Corners show only with a background. The panel reads its space at the sides from a property too,
 * since it stands in the place of the theme's own.
 *
 * @phpstan-import-type Values from PartStylesInterface
 * @phpstan-import-type Place from PartStylesInterface
 */
class EntryStyles implements PartStylesInterface
{
    private const TITLE = '>.mm__link';
    private const PANEL = '>.mm__panel';
    private const PANEL_COLUMNS = '>.mm__panel .mm__cols';
    private const BOX_PY = 8;
    private const BOX_PX = 12;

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
        $title = $part . self::TITLE;
        $colour = $this->values->colour($values, 'c');
        $isBare = $this->values->colour($values, 'bg') === null;

        return $this->rules->written(
            $this->rules->important($part, $colour !== null && $isBare ? ['--mm-item-ink:' . $colour] : []),
            $this->rules->important($title, $this->title($values, $place)),
            $this->rules->important($this->rules->hovered($title), $this->hover($values, $place)),
            ...$this->panel($part, $values, $place)
        );
    }

    /**
     * The declarations of the title
     *
     * @param Values $values
     * @param Place $place
     * @return list<string>
     */
    private function title(array $values, array $place): array
    {
        $colour = $this->values->colour($values, 'c');
        $background = $this->values->colour($values, 'bg');
        $declarations = [];
        if ($colour !== null) {
            $declarations[] = 'color:' . $colour;
        } elseif ($background !== null && !$place['highlighted']) {
            $declarations[] = 'color:' . $this->surfaces->textOn($background, $place['ink']);
        }
        if ($background !== null) {
            $declarations[] = 'background-color:' . $background;
        }
        $declarations = [
            ...$declarations,
            ...$this->rules->typography(
                $this->values->size($values, 'fs'),
                $this->values->weight($values, 'fw'),
                $this->values->letters($values, 'tt')
            ),
        ];
        $boxed = $background !== null || $this->values->colour($values, 'bgh') !== null;
        $declarations = [
            ...$declarations,
            ...($place['bar'] ? $this->box($values, $boxed) : $this->sides($values)),
        ];
        $corners = $this->values->corners($values, 'r');
        if ($boxed && $corners !== null) {
            $declarations[] = 'border-radius:' . $corners . 'px';
        }

        return $declarations;
    }

    /**
     * The declarations of the title while hovered
     *
     * @param Values $values
     * @param Place $place
     * @return list<string>
     */
    private function hover(array $values, array $place): array
    {
        $colour = $this->values->colour($values, 'ch');
        $background = $this->values->colour($values, 'bgh');
        $declarations = [];
        if ($colour !== null) {
            $declarations[] = 'color:' . $colour;
        } elseif ($background !== null && $this->values->colour($values, 'c') === null && !$place['highlighted']) {
            $declarations[] = 'color:' . $this->surfaces->textOn($background, $place['ink']);
        }
        if ($background !== null) {
            $declarations[] = 'background-color:' . $background;
        }

        return $declarations;
    }

    /**
     * The box of an item of the bar, as the properties the bar reads
     *
     * @param Values $values
     * @param bool $boxed Whether the item has a background, always or on hover
     * @return list<string>
     */
    private function box(array $values, bool $boxed): array
    {
        $sides = $this->values->spacing($values, 'px');
        if (!$boxed) {
            return $sides === null ? [] : ['--mm-box-px:' . $sides . 'px'];
        }

        return [
            '--mm-box-self:center',
            '--mm-box-py:' . ($this->values->spacing($values, 'py') ?? self::BOX_PY) . 'px',
            '--mm-box-px:' . ($sides ?? self::BOX_PX) . 'px',
            '--mm-open-mark:0 0 0 2px currentColor',
        ];
    }

    /**
     * The padding at the sides of an entry of a list
     *
     * @param Values $values
     * @return list<string>
     */
    private function sides(array $values): array
    {
        $sides = $this->values->spacing($values, 'px');

        return $sides === null ? [] : ['padding-inline:' . $sides . 'px'];
    }

    /**
     * The rules of the panel an item opens from the bar
     *
     * @param string $part
     * @param Values $values
     * @param Place $place
     * @return list<string>
     */
    private function panel(string $part, array $values, array $place): array
    {
        if (!$place['panel']) {
            return [];
        }
        $panel = $this->values->record($values, 'panel');
        $surface = $this->surfaces->declarations(
            $this->values->colour($panel, 'bg'),
            $place['ink'],
            $place['light']
        );
        $sides = $this->values->spacing($panel, 'px');
        if ($sides !== null) {
            $surface[] = '--mm-panel-px:' . $sides . 'px';
        }
        $gap = $this->values->spacing($panel, 'gap');

        return [
            $this->rules->important($part . self::PANEL, $surface),
            $this->rules->important($part . self::PANEL_COLUMNS, $gap === null ? [] : ['column-gap:' . $gap . 'px']),
        ];
    }
}
