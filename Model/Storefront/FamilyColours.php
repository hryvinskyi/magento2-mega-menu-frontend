<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Storefront;

/**
 * Reads the colours a theme family is configured with: its ink, its bar, its panel, its soft text and its accent
 *
 * Each is six hex digits after a #, and is answered in small letters. A family configured without one of them, or
 * with something that is not such a colour, cannot be made: a screen would draw the family's menu with a colour the
 * storefront does not have.
 */
class FamilyColours
{
    /**
     * The colours a family has, in the order they are answered
     */
    private const NAMES = ['ink', 'bar', 'panel', 'soft', 'accent'];

    /**
     * A colour: `#` and six hex digits, and nothing after them, a newline included
     */
    private const COLOUR = '/^#[0-9a-f]{6}$/Di';

    /**
     * Read a family's colours
     *
     * @param string $family The family's code, which a refusal names
     * @param array<array-key, mixed> $colours Colour name → `#rrggbb`
     * @return array{ink: string, bar: string, panel: string, soft: string, accent: string}
     * @throws \InvalidArgumentException When a colour is missing or is not `#rrggbb`
     */
    public function read(string $family, array $colours): array
    {
        return [
            'ink' => $this->colour($family, $colours, 'ink'),
            'bar' => $this->colour($family, $colours, 'bar'),
            'panel' => $this->colour($family, $colours, 'panel'),
            'soft' => $this->colour($family, $colours, 'soft'),
            'accent' => $this->colour($family, $colours, 'accent'),
        ];
    }

    /**
     * One colour of the family, in small letters
     *
     * @param string $family
     * @param array<array-key, mixed> $colours
     * @param string $name
     * @return string
     * @throws \InvalidArgumentException When the colour is missing or is not `#rrggbb`
     */
    private function colour(string $family, array $colours, string $name): string
    {
        $colour = $colours[$name] ?? null;
        if (!is_string($colour) || preg_match(self::COLOUR, $colour) !== 1) {
            throw new \InvalidArgumentException(sprintf(
                'The theme family "%s" needs its colour "%s" as six hex digits after a #; it has one of %s.',
                $family,
                $name,
                implode(', ', self::NAMES)
            ));
        }

        return strtolower($colour);
    }
}
