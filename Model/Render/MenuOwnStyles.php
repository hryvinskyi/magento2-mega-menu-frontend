<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\CssRules;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\DesignValues;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\PartStylesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\Surfaces;
use InvalidArgumentException;

/**
 * The menu's own stylesheet: its accent, the own design of each of its parts, and the colours of its swatches
 *
 * Every part with an own design is styled wherever it stands — in the bar, in a dropdown at any depth, in a panel,
 * in a tab, in a block's list — by the styles of its kind of part, and once, however many entries share its part.
 * Every rule is scoped to the menu's `nav` and to the part, so two menus on one page never style each other. A
 * swatch that is a colour is styled within its block by the key of the entry that shows it. Text on a part's
 * background reads against the theme family's ink, or a dark grey for a store view without a family; the background
 * behind a part is its own, else that of what it stands in: a block's column, a column's panel. Nothing to say is an
 * empty stylesheet.
 *
 * Each kind of part — `entry`, `column`, `block` — has its styles in the `parts` argument; a kind missing from it
 * fails loudly when the stylesheet is made, rather than leaving that kind's parts silently unstyled.
 *
 * @phpstan-import-type Values from PartStylesInterface
 * @phpstan-import-type Place from PartStylesInterface
 * @phpstan-type Found array{parts: array<string, list<string>>, swatches: array<string, string>}
 */
class MenuOwnStyles
{
    private const KINDS = ['entry', 'column', 'block'];
    private const INK = '#333333';
    private const PANELS = [WrittenSubmenuInterface::PANEL, WrittenSubmenuInterface::TABS];
    private const SWATCH = ' .mm__swatch';
    private const NOTHING = ['parts' => [], 'swatches' => []];

    /**
     * @param array<string,PartStylesInterface> $parts The styles of each kind of part, by its kind
     * @param DesignValues $values
     * @param CssRules $rules
     * @param Surfaces $surfaces
     * @throws InvalidArgumentException When a kind of part has no styles
     */
    public function __construct(
        private readonly array $parts,
        private readonly DesignValues $values,
        private readonly CssRules $rules,
        private readonly Surfaces $surfaces
    ) {
        foreach (self::KINDS as $kind) {
            if (!isset($this->parts[$kind])) {
                throw new InvalidArgumentException(sprintf('The parts of the kind "%s" have no styles.', $kind));
            }
        }
    }

    /**
     * Get the menu's own stylesheet
     *
     * @param WrittenMenuInterface $menu
     * @param ThemeFamilyInterface|null $family The store view's theme family; null when it has none
     * @return string '' when the menu has nothing of its own to style
     */
    public function of(WrittenMenuInterface $menu, ?ThemeFamilyInterface $family): string
    {
        $code = $menu->getHead()->getCode();
        $ink = $this->values->colour($family?->getColours() ?? [], 'ink') ?? self::INK;
        $found = $this->entries($menu->getEntries(), $code, $ink, true, false);
        $parts = $found['parts'];
        $swatches = $found['swatches'];
        ksort($parts);
        ksort($swatches);
        $accent = $this->values->colour(['accent' => $menu->getDesign()->getAccent()], 'accent');

        return implode("\n", [
            ...$this->rules->written(
                $accent === null ? '' : $this->rules->rule($this->rules->wholeMenu($code), [
                    '--mm-hl:' . $accent,
                    '--mm-hl-ink:' . $this->surfaces->textOn($accent, $ink),
                ])
            ),
            ...array_merge(...array_values($parts)),
            ...array_values($swatches),
        ]);
    }

    /**
     * The styles of entries and of everything under them
     *
     * @param list<WrittenEntryInterface> $entries
     * @param string $code The menu's identifier
     * @param string $ink The theme's ink
     * @param bool $bar Whether the entries are the items of the bar
     * @param bool $light Whether the text behind the entries is light
     * @return Found
     */
    private function entries(array $entries, string $code, string $ink, bool $bar, bool $light): array
    {
        $found = self::NOTHING;
        foreach ($entries as $entry) {
            $submenu = $entry->getSubmenu();
            $panel = $bar && $submenu !== null && in_array($submenu->getKind(), self::PANELS, true);
            $values = $entry->getDesign()?->getValues() ?? [];
            $found = $this->joined($found, $this->part('entry', $entry->getPartId(), $values, $code, [
                'ink' => $ink,
                'bar' => $bar,
                'panel' => $panel,
                'highlighted' => $entry->isHighlighted(),
                'light' => $light,
                'kind' => '',
            ]));
            if ($submenu === null) {
                continue;
            }
            $found = $this->joined($found, $this->entries($submenu->getEntries(), $code, $ink, false, false));
            $behind = $panel && $this->surfaces->isLight(
                $this->values->colour($this->values->record($values, 'panel'), 'bg'),
                $ink,
                false
            );
            foreach ($this->columnsOf($submenu) as $column) {
                $found = $this->joined($found, $this->column($column, $code, $ink, $behind));
            }
        }

        return $found;
    }

    /**
     * The styles of a column and of its blocks
     *
     * @param WrittenColumnInterface $column
     * @param string $code The menu's identifier
     * @param string $ink The theme's ink
     * @param bool $behind Whether the text behind the column is light
     * @return Found
     */
    private function column(WrittenColumnInterface $column, string $code, string $ink, bool $behind): array
    {
        $values = $column->getDesign()?->getValues() ?? [];
        $found = $this->part('column', $column->getPartId(), $values, $code, $this->placeIn($ink, $behind));
        $light = $this->surfaces->isLight($this->values->colour($values, 'bg'), $ink, $behind);
        foreach ($column->getBlocks() as $block) {
            $found = $this->joined($found, $this->block($block, $code, $ink, $light));
        }

        return $found;
    }

    /**
     * The styles of a block, of the entries it shows and of their swatches
     *
     * @param WrittenBlockInterface $block
     * @param string $code The menu's identifier
     * @param string $ink The theme's ink
     * @param bool $behind Whether the text behind the block is light
     * @return Found
     */
    private function block(WrittenBlockInterface $block, string $code, string $ink, bool $behind): array
    {
        $values = $block->getDesign()?->getValues() ?? [];
        $place = $this->placeIn($ink, $behind, $block->getKind());
        $found = $this->part('block', $block->getPartId(), $values, $code, $place);
        $all = $block->getAll();
        $shown = $all === null ? $block->getEntries() : [...$block->getEntries(), $all];
        $light = $this->surfaces->isLight($this->values->colour($values, 'bg'), $ink, $behind);
        $found = $this->joined($found, $this->entries($shown, $code, $ink, false, $light));
        $swatch = $this->rules->part($code, $block->getPartId()) . self::SWATCH;
        foreach ($shown as $entry) {
            $colour = $this->values->swatch($entry->getSwatch());
            if ($colour !== null) {
                $selector = $this->rules->withAttribute($swatch, 'data-mm-swatch', $entry->getKey());
                $found['swatches'][$selector] ??= $this->rules->rule($selector, ['background-color:' . $colour]);
            }
        }

        return $found;
    }

    /**
     * The styles of one part's own design
     *
     * @param string $kind
     * @param string $partId
     * @param Values $values
     * @param string $code The menu's identifier
     * @param Place $place
     * @return Found
     */
    private function part(string $kind, string $partId, array $values, string $code, array $place): array
    {
        return $values === [] ? self::NOTHING : [
            'parts' => [$partId => $this->parts[$kind]->rulesOf($this->rules->part($code, $partId), $values, $place)],
            'swatches' => [],
        ];
    }

    /**
     * Where a column or a block stands: inside a submenu, on text that is light or not
     *
     * @param string $ink
     * @param bool $light
     * @param string $kind The kind of a block; '' for a column
     * @return Place
     */
    private function placeIn(string $ink, bool $light, string $kind = ''): array
    {
        return [
            'ink' => $ink,
            'bar' => false,
            'panel' => false,
            'highlighted' => false,
            'light' => $light,
            'kind' => $kind,
        ];
    }

    /**
     * The columns of a submenu: its own, and those of each of its tabs
     *
     * @param WrittenSubmenuInterface $submenu
     * @return list<WrittenColumnInterface>
     */
    private function columnsOf(WrittenSubmenuInterface $submenu): array
    {
        $columns = $submenu->getColumns();
        foreach ($submenu->getTabs() as $tab) {
            $columns = [...$columns, ...$tab->getColumns()];
        }

        return $columns;
    }

    /**
     * Two sets of styles as one, the first kept for a part or a swatch both style
     *
     * @param Found $first
     * @param Found $second
     * @return Found
     */
    private function joined(array $first, array $second): array
    {
        return [
            'parts' => $first['parts'] + $second['parts'],
            'swatches' => $first['swatches'] + $second['swatches'],
        ];
    }
}
