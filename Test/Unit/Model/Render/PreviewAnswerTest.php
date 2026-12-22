<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\DraftMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAddress;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAnswer;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewedMenus;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewRender;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PrintedViews;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RenderedRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use PHPUnit\Framework\TestCase;

class PreviewAnswerTest extends TestCase
{
    /**
     * @var int Store view resolved for the current request
     */
    private int $storeId = 1;

    public function testEachRequestBuildsOnlyWhenShownAndForgetsThePreviousDraftEvenWhenItShowsNothing(): void
    {
        $request = $this->createStub(RequestInterface::class);
        $rendered = $this->createStub(RenderedRequest::class);
        $rendered->method('storeId')->willReturnCallback(fn (): int => $this->storeId);
        $address = $this->createStub(PreviewAddress::class);
        $address->method('askedOf')->willReturnMap([
            [$request, 1, [7, 'https://first.test', null]],
            [$request, 2, [8, 'https://second.test', null]],
            [$request, 3, null],
            [$request, 4, [9, 'https://last.test', null]],
        ]);
        $address->method('draftOf')->willReturnCallback(fn (): ?string => $this->storeId === 1 ? 'expired' : null);
        $config = $this->createStub(MenuSwitchInterface::class);
        $config->method('isEnabled')->willReturnCallback(static fn (int $id): bool => $id !== 2);
        $kept = $this->createMock(KeptDraftMenuInterface::class);
        $kept->expects(self::once())->method('editedMenuOf')->with('expired', 7, 1)->willReturn(null);
        $saved = $this->createStub(DraftMenuInterface::class);
        $menu = $this->createStub(WrittenMenuInterface::class);
        $builds = [];
        $saved->method('editedMenuOf')->willReturnCallback(
            static function (int $menuId, int $storeId) use (&$builds, $menu): WrittenMenuInterface {
                $builds[] = [$menuId, $storeId];

                return $menu;
            }
        );
        $render = $this->createStub(PreviewRender::class);
        $render->method('printOf')->willReturn(
            ['views' => $this->createStub(PrintedViews::class), 'hidden' => ['i_trade']],
            ['views' => $this->createStub(PrintedViews::class), 'hidden' => ['i_guest']]
        );
        $answer = new PreviewAnswer($request, $rendered, $address, $config, new PreviewedMenus($saved, $kept), $render);

        self::assertTrue($answer->isAddressed());
        self::assertSame([], $builds);
        self::assertTrue($answer->isExpired());
        self::assertSame(['i_trade'], $answer->hiddenParts());
        self::assertNotNull($answer->views());

        $this->nextRequest($answer, 2);
        self::assertSame('https://second.test', $answer->editorOrigin());
        self::assertNull($answer->views());
        self::assertSame([], $answer->hiddenParts());
        self::assertFalse($answer->isExpired());

        $this->nextRequest($answer, 3);
        self::assertFalse($answer->isAddressed());
        self::assertNull($answer->views());
        self::assertSame([], $answer->hiddenParts());

        $this->nextRequest($answer, 4);
        self::assertSame(['i_guest'], $answer->hiddenParts());
        self::assertNotNull($answer->views());
        self::assertSame([[7, 1], [9, 4]], $builds);
    }

    private function nextRequest(object $service, int $storeId): void
    {
        if ($service instanceof ResetAfterRequestInterface) {
            $service->_resetState();
        }
        $this->storeId = $storeId;
    }
}
