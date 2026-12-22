<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenuFrontend\Model\Click\Inbox;
use Hryvinskyi\MegaMenuFrontend\Model\Click\ReceiptInterface;
use PHPUnit\Framework\TestCase;

class InboxTest extends TestCase
{
    public function testAJsonRequestIsReadByItsOwnKindWithinTheLimitOfThatKind(): void
    {
        $links = $this->createMock(ReceiptInterface::class);
        $links->method('limit')->willReturn(40);
        $links->expects(self::once())->method('receive')->with(3, ['menu' => 8, 'link' => 'a'])->willReturn(true);
        $openings = $this->createMock(ReceiptInterface::class);
        $openings->method('limit')->willReturn(80);
        $openings->expects(self::once())->method('receive')
            ->with(3, ['menu' => 8, 'openings' => ['12' => [2, 1]]])->willReturn(true);
        $inbox = new Inbox(['link' => $links, 'openings' => $openings]);
        $click = str_pad('{"menu":8,"link":"a"}', 40);
        $opened = str_pad('{"menu":8,"openings":{"12":[2,1]}}', 80);

        self::assertTrue($inbox->take(3, true, 'application/json', $click));
        self::assertTrue($inbox->take(3, true, 'application/json', $opened));
        foreach ([
            'not from a script' => [false, 'application/json', $click],
            'not declared as JSON' => [true, 'text/plain', $click],
            'over the limit of its kind' => [true, 'application/json', $click . ' '],
            'over every limit' => [true, 'application/json', $opened . ' '],
            'no JSON' => [true, 'application/json', '{'],
            'of no kind' => [true, 'application/json', '{"menu":8}'],
        ] as $case => $request) {
            self::assertFalse($inbox->take(3, ...$request), $case);
        }
    }
}
