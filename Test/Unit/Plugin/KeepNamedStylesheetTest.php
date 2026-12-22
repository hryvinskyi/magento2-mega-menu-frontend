<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Plugin;

use Hryvinskyi\MegaMenuFrontend\Plugin\KeepNamedStylesheet;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * How long a browser keeps a menu's own stylesheet: for good when its address names the very content answered, and
 * as long as any other answer when it names a content of before
 */
class KeepNamedStylesheetTest extends TestCase
{
    private const CSS = 'nav[data-mm="main-menu"]{--mm-hl:#1f6f5c}';

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function answers(): array
    {
        $now = sha1(self::CSS);

        return [
            'the content the address names' => ['text/css; charset=utf-8', $now, 'public, max-age=31536000, immutable'],
            'the address of a content of before' => ['text/css; charset=utf-8', sha1('before'), 'no-store'],
            'an answer that is no stylesheet' => ['text/html', $now, 'no-store'],
        ];
    }

    #[DataProvider('answers')]
    public function testOnlyTheContentAnAddressNamesIsKeptForGood(string $type, string $named, string $expected): void
    {
        $headers = ['Content-Type' => $type, 'Cache-Control' => 'no-store'];
        $response = $this->createStub(Http::class);
        $response->method('getContent')->willReturn(self::CSS);
        $response->method('getHeader')->willReturnCallback(
            static fn (string $name): \Laminas\Http\Header\HeaderInterface|false => isset($headers[$name])
                ? \Laminas\Http\Header\GenericHeader::fromString($name . ': ' . $headers[$name])
                : false
        );
        $response->method('setHeader')->willReturnCallback(
            static function (string $name, string $value) use (&$headers, $response): Http {
                $headers[$name] = $value;

                return $response;
            }
        );
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name): ?string => ['v' => $named][$name] ?? null
        );

        (new KeepNamedStylesheet($request))->beforeSendResponse($response);

        self::assertSame($expected, $headers['Cache-Control']);
    }
}
