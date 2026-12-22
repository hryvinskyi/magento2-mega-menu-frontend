<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\StylesAddress;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The address a menu's own stylesheet is asked from: it names the menu and the content linked, and only an address
 * this installation signed names a menu at all
 */
class StylesAddressTest extends TestCase
{
    private const SIGNATURE = 'sig';
    private const KEY = 'the key of this installation';
    private const VERSION = '3f1c';

    public function testTheMenuAnAddressWasWrittenForIsTheMenuItNames(): void
    {
        $address = $this->address();
        $url = $address->urlOf('main-menu-2', self::VERSION);

        self::assertSame('main-menu-2', $address->codeOf($this->requestOf($url)));
    }

    public function testATextThatIsNoMenuIdentifierNamesNoMenuEvenWhenSigned(): void
    {
        $address = $this->address();

        self::assertNull($address->codeOf($this->requestOf($address->urlOf('Main menu', self::VERSION))));
    }

    /**
     * Each way an address can fail to be one this installation wrote for a stylesheet
     *
     * @return array<string, array{string}>
     */
    public static function forgeries(): array
    {
        return [
            'the menu changed after it was signed' => ['another menu'],
            'the content changed after it was signed' => ['another content'],
            'no signature at all' => ['no signature'],
            'a signature cut short' => ['cut short'],
            'the signature of another installation' => ['another installation'],
        ];
    }

    #[DataProvider('forgeries')]
    public function testAnAddressThisInstallationDidNotSignForAStylesheetNamesNoMenu(string $forgery): void
    {
        $address = $this->address();
        $query = $this->queryOf($address->urlOf('main-menu', self::VERSION));
        $signature = is_string($query[self::SIGNATURE] ?? null) ? $query[self::SIGNATURE] : '';
        $forged = match ($forgery) {
            'another menu' => ['menu' => 'other-menu'] + $query,
            'another content' => ['v' => '9b2e'] + $query,
            'no signature' => array_diff_key($query, [self::SIGNATURE => true]),
            'cut short' => [self::SIGNATURE => substr($signature, 0, (int)(strlen($signature) / 2))] + $query,
            default => [
                self::SIGNATURE => $this->queryOf(
                    $this->address('the key of another installation')->urlOf('main-menu', self::VERSION)
                )[self::SIGNATURE] ?? '',
            ] + $query,
        };

        self::assertNull($address->codeOf($this->requestWith($forged)));
    }

    private function address(string $key = self::KEY): StylesAddress
    {
        return new StylesAddress($this->urls(), $this->encryptor($key));
    }

    private function urls(): UrlInterface
    {
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static function (?string $route = null, ?array $parameters = null): string {
                $query = is_array($parameters['_query'] ?? null) ? $parameters['_query'] : [];

                return 'https://shop.test/' . $route . '/?' . http_build_query($query);
            }
        );

        return $urls;
    }

    private function encryptor(string $key): EncryptorInterface
    {
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, $key)
        );

        return $encryptor;
    }

    private function requestOf(string $url): RequestInterface
    {
        return $this->requestWith($this->queryOf($url));
    }

    /**
     * @return array<string, mixed>
     */
    private function queryOf(string $url): array
    {
        parse_str((string)parse_url($url, PHP_URL_QUERY), $query);

        return array_filter($query, 'is_string', ARRAY_FILTER_USE_KEY);
    }

    /**
     * @param array<string, mixed> $parameters
     */
    private function requestWith(array $parameters): RequestInterface
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(
            static fn (string $name, mixed $default = null): mixed => $parameters[$name] ?? $default
        );

        return $request;
    }
}
