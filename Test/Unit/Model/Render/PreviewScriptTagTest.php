<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewScriptTag;
use Hryvinskyi\StorefrontPreview\Api\PreviewScriptFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\PreviewScriptInterface;
use Hryvinskyi\StorefrontPreview\Model\Script\PreviewScript;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\Serialize\SerializerInterface;
use PHPUnit\Framework\TestCase;

/**
 * The script that tells the screen showing a render of a draft what was done in the menu: fetched as a file of its
 * own and run after the page, told the origin of that screen, the parts the render's visit hid, where the menu alone
 * is fetched from and whether the draft it was asked to draw is no longer kept, handed the drawing of the plus sign it
 * puts on the buttons it adds, and asked for at all only where the render names a screen
 */
class PreviewScriptTagTest extends TestCase
{
    private const SCREEN = 'https://admin.example.com';
    private const FRAGMENT = 'https://shop.example.com/mega_menu/preview/fragment/?menu=7&sig=abc';

    public function testTheScriptIsFetchedAsAFileRunAfterThePageAndHandedWhatItTellsAndWhereItFetchesTheMenu(): void
    {
        $renderer = new RecordingAssetRenderer();
        $script = $this->tagOf($renderer);

        $tag = $script->tag(self::SCREEN, ['i_trade', 'b_sale'], self::FRAGMENT, true);

        self::assertSame(
            [
                'printed' => '<script type="application/json" data-mm-hidden>["i_trade","b_sale"]</script>'
                    . '<script type="application/json" data-mm-preview>{"editorOrigin":"https:\\/\\/admin.example.com",'
                    . '"fragmentAddress":"https:\\/\\/shop.example.com\\/mega_menu\\/preview\\/fragment\\/'
                    . '?menu=7&sig=abc","expired":true,"addBlock":"Add a block"}</script>'
                    . '<template data-mm-glyph="add"><svg class="mm__icon">add</svg></template>'
                    . '[external defer Hryvinskyi_MegaMenuFrontend::js/preview.js]',
                'asked for' => [[
                    'file' => 'Hryvinskyi_MegaMenuFrontend::js/preview.js',
                    'render' => 'external',
                    'load' => 'defer',
                    'preload' => false,
                    'attributes' => ['data-mm-editor' => self::SCREEN],
                ]],
            ],
            ['printed' => $tag, 'asked for' => $renderer->scripts()]
        );
    }

    public function testARenderThatNamesNoScreenAsksForNoScriptAndPrintsNoHiddenParts(): void
    {
        $renderer = new RecordingAssetRenderer();

        self::assertSame(
            ['printed' => '', 'asked for' => []],
            [
                'printed' => $this->tagOf($renderer)->tag(null, ['i_trade'], self::FRAGMENT, false),
                'asked for' => $renderer->scripts(),
            ]
        );
    }

    public function testBothBlocksOfDataArePrintedByTheSerializerTheShopNames(): void
    {
        $own = $this->createConfiguredStub(SerializerInterface::class, ['serialize' => '[printed by the shop]']);

        self::assertStringStartsWith(
            '<script type="application/json" data-mm-hidden>[printed by the shop]</script>'
            . '<script type="application/json" data-mm-preview>[printed by the shop]</script>',
            $this->tagOf(new RecordingAssetRenderer(), $own)->tag(self::SCREEN, ['i_trade'], self::FRAGMENT, false)
        );
    }

    /**
     * The tag of a render, drawing its glyphs from a set that holds the plus sign
     */
    private function tagOf(
        RecordingAssetRenderer $renderer,
        SerializerInterface $serializer = new JsonHexTag()
    ): PreviewScriptTag {
        $scripts = $this->createStub(PreviewScriptFactoryInterface::class);
        $scripts->method('create')->willReturnCallback(
            static fn (SerializerInterface $named): PreviewScriptInterface => new PreviewScript($renderer, $named)
        );

        return new PreviewScriptTag(
            $scripts,
            $serializer,
            new PartIconDrawings(new RecordingIconRenderer(['strokes' => ['add']]), new LoggerFake(), 'strokes')
        );
    }
}
