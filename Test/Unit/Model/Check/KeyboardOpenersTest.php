<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Check\EntryMarkupInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Check\KeyboardOpeners;
use Magento\Framework\DomDocument\DomDocumentFactory;
use PHPUnit\Framework\TestCase;

/**
 * Every top of the bar with a submenu opens it from the keyboard and by touch: its printed markup carries a button
 * that says whether the submenu is open and names the panel it opens. A top without one is an error for the store
 * view whose storefront prints it so; with none, the check says how many tops carry the button, each counted once
 * however many store views print it
 */
class KeyboardOpenersTest extends TestCase
{
    private const OPENER = '<li><a href="/bags">Bags</a>'
        . '<button type="button" aria-expanded="false" aria-controls="mm-p-bags">Show Bags submenu</button>'
        . '<div id="mm-p-bags" data-mm-panel></div></li>';
    private const NO_PANEL_NAMED = '<li><a href="/bags">Bags</a>'
        . '<button type="button" aria-expanded="false">Show Bags submenu</button></li>';
    private const PLAIN_LINK = '<li><a href="/sale">Sale</a></li>';

    public function testEachOpeningCategoryCountsOnceAcrossViewsEvenWhenTheGroupEndsInALeaf(): void
    {
        $bar = [
            'group:1' => self::OPENER,
            'group:2' => '<li><button aria-expanded="false" aria-controls="shoes">Shoes</button>'
                . '<div id="shoes" data-mm-panel></div></li>',
            'group:3' => self::PLAIN_LINK,
        ];

        self::assertSame(
            [['keyboard_openers', 'ok', null, null, ['items' => 2]]],
            $this->found(
                [1 => $bar, 2 => $bar],
                $this->entry('group:1', 'group'),
                $this->entry('group:2', 'group'),
                $this->entry('group:3', 'group', false)
            )
        );
    }

    public function testMissingOpenersAreReportedOncePerEditablePartAndAffectedView(): void
    {
        $found = $this->found(
            [
                1 => ['bags' => self::OPENER, 'group:1' => self::PLAIN_LINK, 'group:2' => self::PLAIN_LINK],
                2 => ['bags' => self::NO_PANEL_NAMED, 'group:1' => self::OPENER, 'group:2' => self::PLAIN_LINK],
            ],
            $this->entry('bags', 'bags'),
            $this->entry('group:1', 'group'),
            $this->entry('group:2', 'group')
        );

        self::assertSame(
            [
                ['keyboard_openers', 'error', 'group', 1, []],
                ['keyboard_openers', 'error', 'bags', 2, []],
                ['keyboard_openers', 'error', 'group', 2, []],
            ],
            $found
        );
    }

    public function testAnOpenerKeyedLikeItsPartCannotCoverForASibling(): void
    {
        $found = $this->found(
            [1 => ['group:1' => self::PLAIN_LINK, 'group' => self::OPENER]],
            $this->entry('group:1', 'group'),
            $this->entry('group', 'group')
        );

        self::assertSame(
            [['keyboard_openers', 'error', 'group', 1, []]],
            $found
        );
    }

    public function testAButtonMustNameAPanelOfItsOwnEntry(): void
    {
        $found = $this->found(
            [1 => [
                'shoes' => '<li><button aria-expanded="false" aria-controls="mm-p-bags">Shoes</button>'
                    . '<div id="mm-p-shoes" data-mm-panel></div></li>',
                'hats' => '<li><button aria-expanded="false" aria-controls="label">Hats</button>'
                    . '<span id="label">Hats</span><div id="mm-p-hats" data-mm-panel></div></li>',
                'bags' => self::OPENER,
            ]],
            $this->entry('shoes', 'shoes'),
            $this->entry('hats', 'hats'),
            $this->entry('bags', 'bags')
        );

        self::assertSame(
            [
                ['keyboard_openers', 'error', 'shoes', 1, []],
                ['keyboard_openers', 'error', 'hats', 1, []],
            ],
            $found
        );
    }

    /**
     * What the check finds in a bar of these entries, written for each store view the markup is given for
     *
     * @param array<int, array<string, string>> $markup Store view → entry key → printed markup
     * @param WrittenEntryInterface ...$entries
     * @return list<array{string, string, string|null, int|null, array<string, string|int|bool|null>}>
     */
    private function found(array $markup, WrittenEntryInterface ...$entries): array
    {
        $printed = $this->createStub(EntryMarkupInterface::class);
        $printed->method('of')->willReturnCallback(
            static fn (WrittenMenuInterface $menu): array => $markup[$menu->getHead()->getStoreId()] ?? []
        );
        $menus = array_map(
            fn (int $storeId): WrittenMenuInterface => $this->bar($storeId, ...$entries),
            array_keys($markup)
        );

        return CheckFixture::rows(
            (new KeyboardOpeners($printed, new DomDocumentFactory(), new CheckFixture()))->findingsIn($menus)
        );
    }

    /**
     * @param int $storeId
     * @param WrittenEntryInterface ...$entries
     * @return WrittenMenuInterface
     */
    private function bar(int $storeId, WrittenEntryInterface ...$entries): WrittenMenuInterface
    {
        $head = $this->createStub(WrittenHeadInterface::class);
        $head->method('getStoreId')->willReturn($storeId);
        $menu = $this->createStub(WrittenMenuInterface::class);
        $menu->method('getHead')->willReturn($head);
        $menu->method('getEntries')->willReturn($entries);

        return $menu;
    }

    /**
     * @param string $key
     * @param string $partId
     * @param bool $hasSubmenu
     * @return WrittenEntryInterface
     */
    private function entry(string $key, string $partId, bool $hasSubmenu = true): WrittenEntryInterface
    {
        $entry = $this->createStub(WrittenEntryInterface::class);
        $entry->method('getKey')->willReturn($key);
        $entry->method('getPartId')->willReturn($partId);
        $submenu = $hasSubmenu ? $this->createStub(WrittenSubmenuInterface::class) : null;
        $entry->method('getSubmenu')->willReturn($submenu);

        return $entry;
    }
}
