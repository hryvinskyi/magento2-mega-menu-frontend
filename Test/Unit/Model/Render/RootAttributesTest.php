<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\RootAttributes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The attributes a script adapter asks for on the menu's `nav`: only a plain attribute name is printed (letters,
 * digits and `-`, `:`, `.`, `@`), and never one the menu prints itself or one of the menu's own `data-mm`
 * attributes, whatever its letter case
 */
class RootAttributesTest extends TestCase
{
    /**
     * @return array<string, array{string, bool}>
     */
    public static function names(): array
    {
        return [
            'letters, digits and a hyphen' => ['x-data2', true],
            'a colon' => ['x-bind:class', true],
            'an at sign' => ['@click', true],
            'a dot' => ['x-on:keydown.escape', true],
            'another character: a space would start a second attribute' => ['x-data onclick', false],
            'no name at all' => ['', false],
            "the menu's class" => ['class', false],
            "the menu's class in capitals" => ['CLASS', false],
            "the menu's label" => ['aria-label', false],
            "the menu's identifier" => ['data-mm', false],
            "an attribute of the menu's own namespace" => ['data-mm-ready', false],
            "a name that only begins like the menu's namespace" => ['data-mmx', true],
        ];
    }

    #[DataProvider('names')]
    public function testOnlyAPlainNameTheMenuDoesNotPrintItselfIsKept(string $name, bool $kept): void
    {
        self::assertSame(
            $kept ? [$name => 'value'] : [],
            (new RootAttributes())->allowed([$name => 'value'])
        );
    }

    public function testARefusedNameLeavesTheOthersWithTheirValuesAsGivenAndInTheirOrder(): void
    {
        self::assertSame(
            ['x-data' => '{ open: "no" }', '@keydown.escape' => 'open = false'],
            (new RootAttributes())->allowed(
                ['x-data' => '{ open: "no" }', 'class' => 'theirs', '@keydown.escape' => 'open = false']
            )
        );
    }
}
