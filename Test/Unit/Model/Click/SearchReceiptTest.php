<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SearchRecorderInterface;
use Hryvinskyi\MegaMenuFrontend\Api\ClickConsentInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ClickPolicy;
use Hryvinskyi\MegaMenuFrontend\Model\Click\SearchReceipt;
use PHPUnit\Framework\TestCase;

class SearchReceiptTest extends TestCase
{
    public function testASearchIsCountedForItsOwnStoreViewWithoutClicksBeingCounted(): void
    {
        $recorder = $this->createMock(SearchRecorderInterface::class);
        $recorder->expects(self::exactly(2))->method('record')
            ->willReturnMap([[3, 'strap', '/bags.html', true], [3, 'strap', '', true]]);
        $receipt = new SearchReceipt($this->policy(true), $recorder);
        $sent = ['store' => 3, 'search' => 'strap', 'from' => '/bags.html'];

        self::assertTrue($receipt->receive(3, $sent));
        self::assertTrue($receipt->receive(3, ['from' => ''] + $sent));
        foreach ([
            'of another store view' => ['store' => 4] + $sent,
            'with something nobody asked for' => ['visitor' => 'x'] + $sent,
            'from no path' => ['from' => 'https://shop.test/bags.html'] + $sent,
            'of no text' => ['search' => ['strap']] + $sent,
        ] as $case => $message) {
            self::assertFalse($receipt->receive(3, $message), $case);
        }
    }

    public function testNothingIsCountedOfAVisitorWhoDidNotAgree(): void
    {
        $recorder = $this->createMock(SearchRecorderInterface::class);
        $recorder->expects(self::never())->method('record');
        $receipt = new SearchReceipt($this->policy(false), $recorder);

        self::assertFalse($receipt->receive(3, ['store' => 3, 'search' => 'strap', 'from' => '']));
    }

    private function policy(bool $agreed): ClickPolicy
    {
        $settings = $this->createStub(ClickSettingsInterface::class);
        $settings->method('enabled')->willReturn(false);
        $settings->method('consentRequired')->willReturn(true);
        $guard = $this->createStub(ClickConsentInterface::class);
        $guard->method('allows')->willReturn($agreed);

        return new ClickPolicy($settings, [$guard]);
    }
}
