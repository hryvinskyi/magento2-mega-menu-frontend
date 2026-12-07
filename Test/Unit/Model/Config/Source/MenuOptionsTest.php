<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Config\Source;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Config\Source\MenuOptions;
use PHPUnit\Framework\TestCase;

/**
 * The widget offers every menu by its name and keeps the menu's identifier, which outlives a rename
 */
class MenuOptionsTest extends TestCase
{
    public function testEachMenuIsOfferedByItsNameAndChosenByItsIdentifier(): void
    {
        $menus = $this->createConfiguredStub(MenuRepositoryInterface::class, ['getList' => [
            $this->menu(4, 'footer', 'Footer'),
            $this->menu(1, 'main-menu', 'Main'),
        ]]);

        self::assertSame(
            [['value' => 'footer', 'label' => 'Footer'], ['value' => 'main-menu', 'label' => 'Main']],
            (new MenuOptions($menus))->toOptionArray()
        );
    }

    private function menu(int $id, string $code, string $name): MenuInterface
    {
        return $this->createConfiguredStub(
            MenuInterface::class,
            ['getId' => $id, 'getCode' => $code, 'getName' => $name]
        );
    }
}
