<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles;

/**
 * Reads the values of a part's own design, each only when it is one its field allows
 *
 * A value outside its field's set reads as none, so nothing a stylesheet prints is a value it did not recognise: a
 * colour is `#rrggbb` and is read in small letters, a size, a weight, a spacing and corners are members of their
 * sets, written as a number or as the digits of one.
 */
class DesignValues
{
    private const COLOUR = '/^#[0-9a-f]{6}$/i';
    private const SWATCH = '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i';
    private const SIZES = [12, 13, 14, 15, 16, 18, 20];
    private const WEIGHTS = [400, 600, 700];
    private const SPACING = [0, 4, 8, 12, 16, 24, 32];
    private const CORNERS = [6, 16, 999];
    private const LETTERS = ['caps', 'typed'];

    /**
     * Get a colour
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return string|null `#rrggbb` in small letters; null when there is none
     */
    public function colour(array $values, string $name): ?string
    {
        $value = $values[$name] ?? null;

        return is_string($value) && preg_match(self::COLOUR, $value) === 1 ? strtolower($value) : null;
    }

    /**
     * Get the colour of a swatch
     *
     * @param string $swatch What an entry shows as its swatch
     * @return string|null `#rgb`, `#rrggbb` or `#rrggbbaa` in small letters; null when the swatch is no colour
     */
    public function swatch(string $swatch): ?string
    {
        return preg_match(self::SWATCH, $swatch) === 1 ? strtolower($swatch) : null;
    }

    /**
     * Get a size of text
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return int|null Pixels; null when there is none
     */
    public function size(array $values, string $name): ?int
    {
        return $this->member($values[$name] ?? null, self::SIZES);
    }

    /**
     * Get a weight of text
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return int|null Null when there is none
     */
    public function weight(array $values, string $name): ?int
    {
        return $this->member($values[$name] ?? null, self::WEIGHTS);
    }

    /**
     * Get a spacing
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return int|null Pixels; null when there is none
     */
    public function spacing(array $values, string $name): ?int
    {
        return $this->member($values[$name] ?? null, self::SPACING);
    }

    /**
     * Get the radius of corners
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return int|null Pixels; null for square corners
     */
    public function corners(array $values, string $name): ?int
    {
        return $this->member($values[$name] ?? null, self::CORNERS);
    }

    /**
     * Get how the letters of text are written
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return string|null 'caps' or 'typed'; null when there is none
     */
    public function letters(array $values, string $name): ?string
    {
        $value = $values[$name] ?? null;

        return in_array($value, self::LETTERS, true) ? $value : null;
    }

    /**
     * Whether a flag is set
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return bool
     */
    public function flag(array $values, string $name): bool
    {
        return ($values[$name] ?? null) === true;
    }

    /**
     * Get the values of a record that holds fields of its own
     *
     * @param array<string,mixed> $values
     * @param string $name
     * @return array<string, mixed> Empty when there is none
     */
    public function record(array $values, string $name): array
    {
        $record = $values[$name] ?? null;
        if (!is_array($record)) {
            return [];
        }
        $fields = [];
        foreach ($record as $field => $value) {
            if (is_string($field)) {
                $fields[$field] = $value;
            }
        }

        return $fields;
    }

    /**
     * A number written as a number or as its digits, when it is a member of a set
     *
     * @param mixed $value
     * @param list<int> $set
     * @return int|null
     */
    private function member(mixed $value, array $set): ?int
    {
        $number = is_string($value) && preg_match('/^\d{1,4}$/', $value) === 1 ? (int)$value : $value;

        return is_int($number) && in_array($number, $set, true) ? $number : null;
    }
}
