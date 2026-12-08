<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewScriptTag;
use PHPUnit\Framework\TestCase;

/**
 * The script that tells the screen showing a render of a draft what was done in the menu: fetched as a file of its
 * own and run after the page, told the origin of that screen, and asked for at all only where the render names one
 */
class PreviewScriptTagTest extends TestCase
{
    private const SCREEN = 'https://admin.example.com';

    public function testTheScriptIsFetchedAsAFileRunAfterThePageAndToldTheOriginOfTheScreen(): void
    {
        $renderer = new RecordingAssetRenderer();
        $script = new PreviewScriptTag($renderer);

        $tag = $script->tag(self::SCREEN);

        self::assertSame(
            [
                'printed' => '[external defer Hryvinskyi_MegaMenuFrontend::js/preview.js]',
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

    public function testARenderThatNamesNoScreenAsksForNoScriptAtAll(): void
    {
        $renderer = new RecordingAssetRenderer();

        self::assertSame(
            ['printed' => '', 'asked for' => []],
            ['printed' => (new PreviewScriptTag($renderer))->tag(null), 'asked for' => $renderer->scripts()]
        );
    }
}
