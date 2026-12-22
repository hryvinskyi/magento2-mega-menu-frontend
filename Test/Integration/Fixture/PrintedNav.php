<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

/**
 * A printed menu parsed as a browser would read it, so a test asserts on elements and attributes rather than on
 * the text of the markup
 */
class PrintedNav
{
    /**
     * @param \DOMXPath $xpath
     * @param \DOMElement $nav
     */
    private function __construct(
        private readonly \DOMXPath $xpath,
        private readonly \DOMElement $nav
    ) {
    }

    /**
     * Parse what a menu block printed; it must hold exactly one `nav` of a menu
     *
     * @param string $html
     * @return self
     */
    public static function of(string $html): self
    {
        return self::only($html, '//nav[not(@data-mm-bottom)]');
    }

    /**
     * Parse the bottom bar a block printed, a `nav` of its own; it must hold exactly one
     *
     * @param string $html
     * @return self
     */
    public static function bottomBarOf(string $html): self
    {
        return self::only($html, '//nav[@data-mm-bottom]');
    }

    /**
     * Parse markup that holds exactly one `nav` an XPath expression finds
     *
     * @param string $html
     * @param string $expression
     * @return self
     */
    private static function only(string $html, string $expression): self
    {
        $document = new \DOMDocument();
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_NOERROR | LIBXML_NOWARNING
        );
        $xpath = new \DOMXPath($document);
        $navs = $xpath->query($expression);
        if ($navs === false || $navs->length !== 1 || !$navs->item(0) instanceof \DOMElement) {
            throw new \LogicException('The printed menu holds no single nav: ' . $html);
        }

        return new self($xpath, $navs->item(0));
    }

    /**
     * Get the `nav`
     *
     * @return \DOMElement
     */
    public function nav(): \DOMElement
    {
        return $this->nav;
    }

    /**
     * Get the elements an XPath expression finds, relative to the `nav` or to another element
     *
     * @param string $expression
     * @param \DOMElement|null $context
     * @return list<\DOMElement>
     */
    public function all(string $expression, ?\DOMElement $context = null): array
    {
        $found = $this->xpath->query($expression, $context ?? $this->nav);
        $elements = [];
        foreach ($found === false ? [] : $found as $node) {
            if ($node instanceof \DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    /**
     * Get the one element an XPath expression finds
     *
     * @param string $expression
     * @param \DOMElement|null $context
     * @return \DOMElement
     */
    public function one(string $expression, ?\DOMElement $context = null): \DOMElement
    {
        $elements = $this->all($expression, $context);
        if (count($elements) !== 1) {
            throw new \LogicException(sprintf('%d elements match %s.', count($elements), $expression));
        }

        return $elements[0];
    }

    /**
     * Whether an XPath expression finds an element
     *
     * @param string $expression
     * @param \DOMElement|null $context
     * @return bool
     */
    public function has(string $expression, ?\DOMElement $context = null): bool
    {
        return $this->all($expression, $context) !== [];
    }

    /**
     * Get the item of an entry by its key
     *
     * @param string $key
     * @return \DOMElement
     */
    public function item(string $key): \DOMElement
    {
        return $this->one(sprintf('.//li[@data-mm-key="%s"]', $key));
    }

    /**
     * Get the element of the menu with an id
     *
     * @param string $id
     * @return \DOMElement|null Null when the menu holds none
     */
    public function byId(string $id): ?\DOMElement
    {
        $elements = $id === '' ? [] : $this->all(sprintf('.//*[@id="%s"]', $id));

        return count($elements) === 1 ? $elements[0] : null;
    }

    /**
     * Get every id the menu's elements carry
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_map(
            static fn (\DOMElement $element): string => $element->getAttribute('id'),
            $this->all('.//*[@id]')
        );
    }

    /**
     * Get the config the menu's script reads, decoded
     *
     * @return array<mixed>
     */
    public function config(): array
    {
        $config = json_decode($this->one('./script[@data-mm-config]')->textContent, true, 8, JSON_THROW_ON_ERROR);
        if (!is_array($config)) {
            throw new \LogicException('The config is not a JSON object.');
        }

        return $config;
    }

    /**
     * An XPath predicate that holds for an element with a class
     *
     * @param string $class
     * @return string
     */
    public static function hasClass(string $class): string
    {
        return sprintf('contains(concat(" ", normalize-space(@class), " "), " %s ")', $class);
    }

    /**
     * Get the classes of an element
     *
     * @param \DOMElement $element
     * @return list<string>
     */
    public static function classes(\DOMElement $element): array
    {
        $classes = preg_split('/\s+/', trim($element->getAttribute('class')));

        return $classes === false ? [] : array_values(array_filter($classes, static fn (string $c): bool => $c !== ''));
    }
}
