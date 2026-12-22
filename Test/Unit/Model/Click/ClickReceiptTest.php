<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickRecorderInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickVersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Hryvinskyi\MegaMenuFrontend\Api\ClickConsentInterface;
use Hryvinskyi\MegaMenuFrontend\Api\ClickPublisherInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ClickPolicy;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ClickReceipt;
use Hryvinskyi\MegaMenuFrontend\Model\Click\CountedPage;
use PHPUnit\Framework\TestCase;

class ClickReceiptTest extends TestCase
{
    private const NAVIGATION = [
        'menu' => 8, 'store' => 2, 'bar' => 'bar', 'panel' => 'fresh',
        'top' => 'Gear', 'link' => 'cards@7:p42', 'phone' => true,
    ];

    public function testTheCurrentPanelUnderAWarmBarUsesTheFullWrittenRevisionAndConsentAtReceipt(): void
    {
        $guard = $this->createStub(ClickConsentInterface::class);
        $guard->method('browser')->willReturn(['api' => 'choices', 'category' => 'stats']);
        $allowed = true;
        $guard->method('allows')->willReturnCallback(static function () use (&$allowed): bool {
            return $allowed;
        });
        $policy = new ClickPolicy($this->settings(true, true), [$guard]);
        $recorder = $this->createMock(ClickRecorderInterface::class);
        $recorder->expects(self::once())->method('record')
            ->with(8, 2, 'latest', 'Gear', 'cards@7:p42', true)->willReturn(true);
        $receipt = $this->receiver($policy, $recorder);
        self::assertSame([['api' => 'choices', 'category' => 'stats']], $policy->browser(2));
        foreach ([
            'old panel' => ['panel' => 'old'],
            'missing panel stamp' => ['panel' => null],
            'stale bar' => ['bar' => 'old'],
            'different view' => ['store' => 1],
            'fractional menu' => ['menu' => 8.5],
            'ambiguous device' => ['phone' => 'false'],
            'unrecognized field' => ['url' => '/sale'],
        ] as $case => $changes) {
            self::assertFalse($receipt->receive(2, $changes + self::NAVIGATION), $case);
        }
        $allowed = false;
        self::assertFalse($receipt->receive(2, self::NAVIGATION), 'Revoked after activation');
        $allowed = true;
        self::assertTrue($receipt->receive(2, self::NAVIGATION));
    }

    public function testOnlyActiveStoreGuardsWithThePreferenceOnRequireConsent(): void
    {
        $guard = $this->createStub(ClickConsentInterface::class);
        $guard->method('browser')->willReturnMap([
            [1, ['api' => 'choices', 'category' => 'statistics']],
            [2, null],
        ]);
        $policy = new ClickPolicy($this->settings(true, true), [$guard]);
        self::assertTrue($policy->requiresConsent(1));
        self::assertFalse($policy->requiresConsent(2));
        self::assertFalse((new ClickPolicy($this->settings(true, true)))->requiresConsent(1));
        self::assertFalse((new ClickPolicy($this->settings(true, false), [$guard]))->requiresConsent(1));
    }

    public function testABarLinkNeedsNoPanelAndNoInstalledPolicyAllowsIt(): void
    {
        $policy = new ClickPolicy($this->settings(true, true));
        $recorder = $this->createMock(ClickRecorderInterface::class);
        $recorder->expects(self::once())->method('record')
            ->with(8, 2, 'latest', 'Gear', 'Gear', false)->willReturn(true);
        self::assertSame([], $policy->browser(2));
        self::assertTrue($this->receiver($policy, $recorder)->receive(2, [
            'link' => 'Gear', 'panel' => null, 'phone' => false,
        ] + self::NAVIGATION));
    }

    public function testTheLayerGetsOnlyCountedClicksAndNothingWhileCountingIsOff(): void
    {
        $publisher = $this->createMock(ClickPublisherInterface::class);
        $publisher->expects(self::once())->method('publish')->with(2, 'Tote', 'Bags / New', 51);
        $recorder = $this->createMock(ClickRecorderInterface::class);
        $recorder->expects(self::exactly(2))->method('record')->willReturnMap([
            [8, 2, 'latest', 'gear', 'cards@7:p42', true, false],
            [8, 2, 'latest', 'Gear', 'cards@7:p42', true, true],
        ]);
        $off = new ClickPolicy($this->settings(false, false, true), [], [$publisher]);
        self::assertNull($off->browser(2));
        self::assertFalse($this->receiver($off, $recorder)->receive(2, self::NAVIGATION));
        $on = new ClickPolicy($this->settings(true, false, true), [], [$publisher]);
        self::assertFalse($this->receiver($on, $recorder)->receive(2, ['top' => 'gear'] + self::NAVIGATION));
        self::assertTrue($this->receiver($on, $recorder)->receive(2, self::NAVIGATION));
    }

    private function settings(bool $count, bool $consent, bool $layer = false): ClickSettingsInterface
    {
        return $this->createConfiguredStub(ClickSettingsInterface::class, [
            'enabled' => $count, 'consentRequired' => $consent, 'sendToLayer' => $layer,
        ]);
    }

    private function receiver(ClickPolicy $policy, ClickRecorderInterface $recorder): ClickReceipt
    {
        $head = $this->createConfiguredStub(WrittenHeadInterface::class, [
            'getMenuId' => 8, 'getStoreId' => 2, 'getBarHash' => 'bar',
            'getSubmenusHash' => 'fresh', 'getRevision' => 'latest',
        ]);
        $menu = $this->createConfiguredStub(WrittenMenuInterface::class, ['getHead' => $head]);
        $menus = $this->createStub(WrittenMenuLookupInterface::class);
        $menus->method('writtenMenuOf')->willReturnMap([[8, 2, $menu]]);
        $links = $this->createConfiguredStub(ClickLinksInterface::class, ['of' => [[
            'top' => 'Gear', 'link' => 'cards@7:p42', 'title' => 'Tote', 'barTitle' => 'Bags', 'where' => 'New',
        ]]]);
        $enabled = $this->createConfiguredStub(MenuSwitchInterface::class, ['isEnabled' => true]);

        $versions = $this->createStub(ClickVersionInterface::class);
        $versions->method('current')->willReturnMap([[8, 2, 'latest', 51]]);

        return new ClickReceipt(
            new CountedPage($enabled, $policy, $menus),
            $policy,
            $recorder,
            $links,
            $versions
        );
    }
}
