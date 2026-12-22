<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles;

/**
 * Writes the selectors, the declarations of text and the rules of a menu's own stylesheet
 *
 * A menu's identifier and a part's are written into a selector as CSS strings in which every character but a
 * letter, a digit, `_` and `-` is escaped by its code, so nothing an identifier holds can end the string, the rule
 * or the element a stylesheet is printed in. A part's declarations are important: they stand where a `style`
 * attribute of the part would, and so outrank the menu's general rules, however specific those are.
 */
class CssRules
{
    private const PLAIN = '/[^A-Za-z0-9_-]/';
    private const IMPORTANT = '!important';

    /**
     * Get the selector of a menu's `nav`
     *
     * @param string $menuCode
     * @return string
     */
    public function menu(string $menuCode): string
    {
        return $this->withAttribute('nav', 'data-mm', $menuCode);
    }

    /**
     * Get the selector of everything a menu prints: its `nav`, and its bottom bar, which stands apart from it
     *
     * @param string $menuCode
     * @return string
     */
    public function wholeMenu(string $menuCode): string
    {
        return $this->menu($menuCode) . ',' . $this->withAttribute('nav', 'data-mm-bottom-of', $menuCode);
    }

    /**
     * Get the selector of a part of a menu
     *
     * @param string $menuCode
     * @param string $partId
     * @return string
     */
    public function part(string $menuCode, string $partId): string
    {
        return $this->withAttribute($this->menu($menuCode) . ' ', 'data-mm-part', $partId);
    }

    /**
     * Get a selector narrowed to the elements whose attribute holds a value
     *
     * @param string $selector
     * @param string $attribute A plain attribute name
     * @param string $value
     * @return string
     */
    public function withAttribute(string $selector, string $attribute, string $value): string
    {
        return $selector . '[' . $attribute . '=' . $this->string($value) . ']';
    }

    /**
     * Get a selector that holds while what it selects is hovered or has the keyboard's focus
     *
     * @param string $selector
     * @return string
     */
    public function hovered(string $selector): string
    {
        return $selector . ':hover,' . $selector . ':focus-visible';
    }

    /**
     * Get a rule of the menu's own
     *
     * @param string $selector
     * @param list<string> $declarations Each `property:value`
     * @return string '' when there are no declarations
     */
    public function rule(string $selector, array $declarations): string
    {
        return $declarations === [] ? '' : $selector . '{' . implode(';', $declarations) . '}';
    }

    /**
     * Get a rule of a part's own design, each of its declarations important
     *
     * @param string $selector
     * @param list<string> $declarations Each `property:value`
     * @return string '' when there are no declarations
     */
    public function important(string $selector, array $declarations): string
    {
        return $this->rule(
            $selector,
            array_map(static fn (string $declaration): string => $declaration . self::IMPORTANT, $declarations)
        );
    }

    /**
     * Get the declarations of a text's size, weight and letters
     *
     * @param int|null $size Pixels; null for the theme's
     * @param int|null $weight Null for the theme's
     * @param string|null $letters 'caps', 'typed', or null for the theme's
     * @return list<string>
     */
    public function typography(?int $size, ?int $weight, ?string $letters): array
    {
        $declarations = [];
        if ($size !== null) {
            $declarations[] = 'font-size:' . $size . 'px';
        }
        if ($weight !== null) {
            $declarations[] = 'font-weight:' . $weight;
        }

        return [...$declarations, ...match ($letters) {
            'caps' => ['text-transform:uppercase', 'letter-spacing:.09em'],
            'typed' => ['text-transform:none', 'letter-spacing:.01em'],
            default => [],
        }];
    }

    /**
     * Get the rules that are not empty
     *
     * @param string $rules
     * @return list<string>
     */
    public function written(string ...$rules): array
    {
        return array_values(array_filter($rules, static fn (string $rule): bool => $rule !== ''));
    }

    /**
     * A text as a CSS string
     *
     * @param string $text
     * @return string
     */
    private function string(string $text): string
    {
        $escaped = preg_replace_callback(
            self::PLAIN . 'u',
            static fn (array $character): string => '\\' . dechex((int)mb_ord($character[0], 'UTF-8')) . ' ',
            $text
        ) ?? preg_replace_callback(
            self::PLAIN,
            static fn (array $byte): string => '\\' . dechex(ord($byte[0])) . ' ',
            $text
        ) ?? '';

        return '"' . $escaped . '"';
    }
}
