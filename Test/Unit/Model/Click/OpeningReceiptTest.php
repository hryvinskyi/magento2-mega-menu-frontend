<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\OpeningRecorderInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ClickPolicy;
use Hryvinskyi\MegaMenuFrontend\Model\Click\CountedPage;
use Hryvinskyi\MegaMenuFrontend\Model\Click\OpeningReceipt;
use PHPUnit\Framework\TestCase;

class OpeningReceiptTest extends TestCase
{
    private const MESSAGE = [
        'menu' => 8, 'store' => 2, 'bar' => 'bar', 'panel' => 'fresh', 'phone' => true,
        'openings' => ['Gear' => [3, 1], 12 => [0, 1]],
    ];

    public function testOnlyAWellFormedMessageOfTheCurrentPageIsCounted(): void
    {
        $recorder = $this->createMock(OpeningRecorderInterface::class);
        $recorder->expects(self::once())->method('record')->with(8, 2, 'latest', [
            'Gear' => ['opens' => 3, 'followed' => 1],
            12 => ['opens' => 0, 'followed' => 1],
        ], true)->willReturn(true);
        $receipt = $this->receiver($recorder);

        foreach ([
            'panels of an older menu' => ['panel' => 'old'],
            'no stamp of the panels' => ['panel' => null],
            'ambiguous device' => ['phone' => 1],
            'unrecognized field' => ['top' => 'Gear'],
            'nothing opened' => ['openings' => []],
            'no list of openings' => ['openings' => 'Gear'],
            'a key no menu writes' => ['openings' => ['Gear' => [1, 0], 'a b' => [1, 0]]],
            'one number' => ['openings' => ['Gear' => [1]]],
            'three numbers' => ['openings' => ['Gear' => [1, 0, 0]]],
            'named numbers' => ['openings' => ['Gear' => ['opens' => 1, 'followed' => 0]]],
            'half an opening' => ['openings' => ['Gear' => [1.5, 0]]],
            'a written number' => ['openings' => ['Gear' => [1, '0']]],
        ] as $case => $changes) {
            self::assertFalse($receipt->receive(2, $changes + self::MESSAGE), $case);
        }
        self::assertTrue($receipt->receive(2, self::MESSAGE));
    }

    private function receiver(OpeningRecorderInterface $recorder): OpeningReceipt
    {
        $head = $this->createConfiguredStub(WrittenHeadInterface::class, [
            'getMenuId' => 8, 'getStoreId' => 2, 'getBarHash' => 'bar',
            'getSubmenusHash' => 'fresh', 'getRevision' => 'latest',
        ]);
        $menus = $this->createConfiguredStub(WrittenMenuLookupInterface::class, [
            'writtenMenuOf' => $this->createConfiguredStub(WrittenMenuInterface::class, ['getHead' => $head]),
        ]);
        $settings = $this->createConfiguredStub(ClickSettingsInterface::class, ['enabled' => true]);

        return new OpeningReceipt(
            new CountedPage(
                $this->createConfiguredStub(MenuSwitchInterface::class, ['isEnabled' => true]),
                new ClickPolicy($settings),
                $menus
            ),
            $recorder
        );
    }
}
