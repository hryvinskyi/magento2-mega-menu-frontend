<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAddress;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\AskedAddresses;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\DraftedMenus;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Cache;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The menu alone, for the draft on an editor's screen, asked through the application at the address the render of
 * the draft is fetched from: the bar and its panels drawn from the kept draft, the draft's own styles as text a page
 * can apply under its own content security policy, and nothing at all for an address this installation did not sign
 */
#[
    AppArea('frontend'),
    AppIsolation(true),
    DbIsolation(true),
    Cache('full_page', true),
    Cache('block_html', true),
]
class PreviewFragmentTest extends AbstractController
{
    use AskedAddresses;
    use DraftedMenus;

    /**
     * The origin of the document that shows the render
     */
    private const EDITOR = 'http://localhost';

    public function testTheMenuOfAKeptDraftIsAnsweredAloneWithItsOwnStylesAsText(): void
    {
        $menu = Menus::inHeader('Fragment', [Menus::item('i_live', 'What is published')], ['bottomBar' => true]);
        $this->draftOf($menu, [Menus::item('i_draft', 'What is saved')]);
        $token = $this->keptDraftOf($menu, [
            Menus::with(Menus::item('i_draft', 'What is on the screen'), ['ds' => ['bg' => '#1f3a2e']]),
        ]);

        $this->askUncached($this->fragmentOf($this->previewOf($menu, self::EDITOR)) . '&draft=' . $token);

        $answer = json_decode($this->answerBody(), true);
        $nav = is_array($answer) && is_string($answer['nav'] ?? null) ? $answer['nav'] : '';
        $bottom = is_array($answer) && is_string($answer['bottom'] ?? null) ? $answer['bottom'] : '';
        $styles = is_array($answer) && is_string($answer['styles'] ?? null) ? $answer['styles'] : '';
        self::assertSame(
            [
                'status' => 200,
                'what it holds' => ['bottom', 'hidden', 'nav', 'styles'],
                'a menu' => true,
                'its bottom bar, apart from it' => [true, false],
                'the draft on the screen' => true,
                'the saved draft' => false,
                'an attribute that styles an element' => false,
                "the draft's own rule" => true,
                'a style element' => false,
                'kept by' => 'must-revalidate, no-cache, no-store',
                'indexed by search engines' => 'noindex',
                'read as anything but what it says it is' => 'nosniff',
            ],
            [
                'status' => $this->answer()->getHttpResponseCode(),
                'what it holds' => $this->keysOf($answer),
                'a menu' => str_starts_with(ltrim($nav), '<nav') && str_contains($nav, 'data-mm='),
                'its bottom bar, apart from it' => [
                    str_contains($bottom, 'data-mm-bottom='),
                    str_contains($nav, 'data-mm-bottom='),
                ],
                'the draft on the screen' => str_contains($nav, 'What is on the screen'),
                'the saved draft' => str_contains($nav, 'What is saved'),
                'an attribute that styles an element' => preg_match('#\sstyle=#i', $nav) === 1,
                "the draft's own rule" => str_contains($styles, '[data-mm-part="i_draft"]')
                    && str_contains($styles, '#1f3a2e'),
                'a style element' => str_contains($styles, '<style'),
                'kept by' => $this->answerHeader('Cache-Control'),
                'indexed by search engines' => $this->answerHeader('X-Robots-Tag'),
                'read as anything but what it says it is' => $this->answerHeader('X-Content-Type-Options'),
            ]
        );
    }

    public function testAColumnWithoutABlockAndABlockWithNothingToShowArePrintedForThePersonEditingTheMenu(): void
    {
        $menu = Menus::inHeader('New panel', [Menus::item('i_live', 'What is published')]);
        $token = $this->keptDraftOf($menu, [
            Menus::with(Menus::item('i_new', 'Bags'), ['sub' => 'mega', 'kids' => [
                ['id' => 'c_new', 'k' => 'col', 'w' => 4, 'kids' => []],
                ['id' => 'c_links', 'k' => 'col', 'w' => 8, 'kids' => [
                    ['id' => 'b_links', 'k' => 'links', 't' => ['*' => 'Looking after it'], 'kids' => []],
                ]],
            ]]),
        ]);

        $this->askUncached($this->fragmentOf($this->previewOf($menu, self::EDITOR)) . '&draft=' . $token);

        $answer = json_decode($this->answerBody(), true);
        self::assertIsArray($answer);
        self::assertIsString($answer['nav']);
        self::assertStringContainsString('data-mm-part="c_new"', $answer['nav']);
        self::assertStringContainsString('data-mm-part="b_links"', $answer['nav']);
        self::assertStringContainsString('Looking after it', $answer['nav']);
    }

    public function testASignedFragmentForAReplacedDraftIsGoneWithAnEmptyBody(): void
    {
        $menu = Menus::inHeader('Earlier draft', [Menus::item('i_live', 'Published')]);
        $token = $this->keptDraftOf($menu, [Menus::item('i_draft', 'Earlier')]);
        $drafts = Menus::get(\Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftsInterface::class);
        $content = $drafts->contentOf($token, $menu->getId());
        self::assertNotNull($content);
        $drafts->keep($menu->getId(), $content, $token);

        $this->askUncached($this->fragmentOf($this->previewOf($menu, self::EDITOR)) . '&draft=' . $token);

        self::assertSame(410, $this->answer()->getHttpResponseCode());
        self::assertSame('', $this->answerBody());
    }

    public function testAnAddressWithOneCharacterAlteredIsNotFoundAndAnswersNothing(): void
    {
        $menu = Menus::inHeader('Fragment forged', [Menus::item('i_live', 'What is published')]);
        $token = $this->keptDraftOf($menu, [Menus::item('i_draft', 'What is on the screen')]);
        $address = $this->fragmentOf($this->previewOf($menu, self::EDITOR)) . '&draft=' . $token;

        $this->askUncached((string)preg_replace_callback(
            '#sig=([0-9a-f]+)#',
            static fn (array $found): string => 'sig=' . substr($found[1], 0, -1)
                . (str_ends_with($found[1], '0') ? '1' : '0'),
            $address
        ));

        self::assertSame(
            ['status' => 404, 'a body at all' => ''],
            ['status' => $this->answer()->getHttpResponseCode(), 'a body at all' => $this->answerBody()]
        );
    }

    /**
     * The address of the menu alone for the render at an address, written by the service the render's page asks
     *
     * @param string $previewAddress
     * @return string
     */
    private function fragmentOf(string $previewAddress): string
    {
        parse_str((string)parse_url($previewAddress, PHP_URL_QUERY), $query);
        $request = $this->_objectManager->create(HttpRequest::class);
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setParams($query);
        $address = (string)Menus::get(PreviewAddress::class)->fragmentOf($request, Menus::STORE_VIEW);
        self::assertNotSame('', $address, 'The render writes no address of the menu alone.');

        return $address;
    }

    /**
     * The names of what an answer holds, sorted
     *
     * @param mixed $answer
     * @return list<string>
     */
    private function keysOf(mixed $answer): array
    {
        $keys = is_array($answer) ? array_map('strval', array_keys($answer)) : [];
        sort($keys);

        return $keys;
    }
}
