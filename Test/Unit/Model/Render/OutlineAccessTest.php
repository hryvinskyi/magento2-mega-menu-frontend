<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\OutlineAccess;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OutlineAccessTest extends TestCase
{
    /** @return list<array{bool,string,string|false,bool}> */
    public static function visits(): array
    {
        return [
            [true, '192.0.2.1, 2001:db8::1', '2001:db8::1', true],
            [false, '192.0.2.1', '192.0.2.1', false],
            [true, '', '192.0.2.1', false],
            [true, '192.0.2.10', '192.0.2.1', false],
            [true, '192.0.2.1,', false, false],
            [true, 'shop.example', 'shop.example', false],
        ];
    }

    #[DataProvider('visits')]
    public function testOnlyAnExplicitDeveloperAddressInAnEnabledViewGetsOutlines(
        bool $enabled,
        string $allowed,
        string|false $visitor,
        bool $expected
    ): void {
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('isSetFlag')->willReturnMap([
            ['hryvinskyi_mega_menu/developer/outline', ScopeInterface::SCOPE_STORE, 7, $enabled],
        ]);
        $config->method('getValue')->willReturnMap([
            ['dev/restrict/allow_ips', ScopeInterface::SCOPE_STORE, 7, $allowed],
        ]);
        $remote = $this->createStub(RemoteAddress::class);
        $remote->method('getRemoteAddress')->willReturn($visitor);
        self::assertSame($expected, (new OutlineAccess($config, $remote))->allowed(7));
    }
}
