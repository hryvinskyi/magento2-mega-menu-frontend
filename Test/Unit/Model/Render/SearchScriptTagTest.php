<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SearchSwitchInterface;
use Hryvinskyi\MegaMenuFrontend\Api\ClickConsentInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ClickPolicy;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SearchScriptTag;
use Magento\Framework\Serialize\Serializer\JsonHexTag;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\TestCase;

class SearchScriptTagTest extends TestCase
{
    public function testTheScriptIsAskedForOnlyWhereSearchesAreCountedAndToldWhatItMustAskTheVisitor(): void
    {
        $settings = $this->createStub(ClickSettingsInterface::class);
        $settings->method('enabled')->willReturn(false);
        $settings->method('consentRequired')->willReturn(true);
        $guard = $this->createStub(ClickConsentInterface::class);
        $guard->method('browser')->willReturn(['api' => 'shopChoices', 'category' => 'statistics']);
        $switch = $this->createStub(SearchSwitchInterface::class);
        $switch->method('isOn')->willReturnMap([[3, true], [4, false]]);
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturn('https://shop.test/mega_menu/search/index/');
        $renderer = new RecordingAssetRenderer();
        $tag = new SearchScriptTag($renderer, $switch, new ClickPolicy($settings, [$guard]), $urls, new JsonHexTag());

        self::assertSame(
            ['', '[external defer Hryvinskyi_MegaMenuFrontend::js/search.js]'],
            [$tag->tag(4), $tag->tag(3)]
        );
        self::assertSame(
            [
                'store' => 3, 'url' => 'https://shop.test/mega_menu/search/index/',
                'guards' => [['api' => 'shopChoices', 'category' => 'statistics']],
            ],
            json_decode($renderer->scripts()[0]['attributes']['data-mm-search'] ?? '', true)
        );
    }
}
