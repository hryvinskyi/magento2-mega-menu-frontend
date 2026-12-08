<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAddress;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The address a draft is previewed at: only an address this installation signed, whose life is not over and whose
 * store view is the one being answered, names a menu at all
 */
class PreviewAddressTest extends TestCase
{
    /**
     * The query field that carries the signature of the facts
     */
    private const SIGNATURE = 'sig';

    /**
     * How long an address this installation writes may be asked for, in seconds
     */
    private const LIFETIME = 600;

    /**
     * The instant the addresses of this test are written at
     */
    private const WRITTEN_AT = 1800000000;

    /**
     * The secret of the installation whose addresses are read here
     */
    private const KEY = 'the key of this installation';

    /**
     * What a forgery puts in the field it changes, where the value is not a text of its own
     */
    private const AS_A_LIST = '{a list}';
    private const CUT_SHORT = '{cut short}';
    private const OF_ANOTHER_INSTALLATION = '{another installation}';

    /**
     * The menu, the store view and the editor's origin of the address these tests write
     */
    private const MENU = 7;
    private const STORE = 3;
    private const ORIGIN = 'https://admin.shop.test:8443';

    public function testWhatTheEditorWritesIntoTheAddressTheRouteReadsBack(): void
    {
        $address = $this->address();

        $written = $this->requestOf($address->urlOf(self::MENU, self::STORE, self::ORIGIN));

        self::assertSame([self::MENU, self::ORIGIN], $address->askedOf($written, self::STORE));
    }

    /**
     * Each way an address can fail to be one this installation wrote
     *
     * @return array<string, array{string, string|null, int}> The query field to change, what to put in it, and the
     *         store view the altered address is asked for, so that only the signature can refuse it
     */
    public static function forgeries(): array
    {
        return [
            'the menu changed after it was signed' => ['menu', '8', self::STORE],
            'the store view changed after it was signed' => ['store', '4', 4],
            'the editor\'s origin changed after it was signed' => ['origin', 'https://evil.test', self::STORE],
            'the end of its life changed after it was signed' => ['until', '1900000000', self::STORE],
            'a fact given as a list rather than a text' => ['origin', self::AS_A_LIST, self::STORE],
            'no signature at all' => [self::SIGNATURE, null, self::STORE],
            'a signature cut short' => [self::SIGNATURE, self::CUT_SHORT, self::STORE],
            'the signature of another installation' => [self::SIGNATURE, self::OF_ANOTHER_INSTALLATION, self::STORE],
        ];
    }

    #[DataProvider('forgeries')]
    public function testAnAddressThisInstallationDidNotSignNamesNothing(
        string $field,
        ?string $value,
        int $storeId
    ): void {
        $address = $this->address();
        $query = $this->queryOf($address->urlOf(self::MENU, self::STORE, self::ORIGIN));

        $forged = $this->requestWith($this->changed($query, $field, $value));

        self::assertNull($address->askedOf($forged, $storeId));
    }

    /**
     * @return array<string, array{int, array{int, string}|null}>
     */
    public static function lifetimes(): array
    {
        return [
            'the last instant of its life' => [self::LIFETIME, [self::MENU, self::ORIGIN]],
            'the instant after its life' => [self::LIFETIME + 1, null],
        ];
    }

    /**
     * @param array{int, string}|null $read
     */
    #[DataProvider('lifetimes')]
    public function testAnAddressIsReadUntilTheEndOfItsLifeAndNoLonger(int $secondsLater, ?array $read): void
    {
        $written = $this->requestOf(
            $this->address()->urlOf(self::MENU, self::STORE, self::ORIGIN)
        );

        $asked = $this->address(self::KEY, self::WRITTEN_AT + $secondsLater)->askedOf($written, self::STORE);

        self::assertSame($read, $asked);
    }

    public function testAnAddressNamesNothingForAStoreViewOtherThanItsOwn(): void
    {
        $address = $this->address();

        $written = $this->requestOf($address->urlOf(self::MENU, self::STORE, self::ORIGIN));

        self::assertNull($address->askedOf($written, self::STORE + 1));
    }

    /**
     * @return array<string, array{int, string}>
     */
    public static function factsNoEditorWrites(): array
    {
        return [
            'a menu that is no id' => [0, self::ORIGIN],
            'an origin that is no origin' => [self::MENU, 'javascript:alert(1)'],
        ];
    }

    #[DataProvider('factsNoEditorWrites')]
    public function testAFactInAFormNoEditorWritesNamesNothing(int $menuId, string $origin): void
    {
        $address = $this->address();

        $written = $this->requestOf($address->urlOf($menuId, self::STORE, $origin));

        self::assertNull($address->askedOf($written, self::STORE));
    }

    /**
     * The query of a signed address with one field changed
     *
     * @param array<string, mixed> $query
     * @param string $field
     * @param string|null $value Null to leave the field out
     * @return array<string, mixed>
     */
    private function changed(array $query, string $field, ?string $value): array
    {
        if ($value === null) {
            unset($query[$field]);

            return $query;
        }
        $signature = is_string($query[self::SIGNATURE] ?? null) ? $query[self::SIGNATURE] : '';
        $query[$field] = match ($value) {
            self::AS_A_LIST => [$query[$field] ?? ''],
            self::CUT_SHORT => substr($signature, 0, (int)(strlen($signature) / 2)),
            self::OF_ANOTHER_INSTALLATION => $this->queryOf(
                $this->address('the key of another installation')->urlOf(self::MENU, self::STORE, self::ORIGIN)
            )[self::SIGNATURE] ?? '',
            default => $value,
        };

        return $query;
    }

    private function address(string $key = self::KEY, int $now = self::WRITTEN_AT): PreviewAddress
    {
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static function (?string $route = null, ?array $parameters = null): string {
                $query = is_array($parameters['_query'] ?? null) ? $parameters['_query'] : [];

                return 'https://shop.test/' . $route . '/?' . http_build_query($query);
            }
        );
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, $key)
        );
        $clock = $this->createConfiguredStub(UtcClockInterface::class, [
            'now' => new \DateTimeImmutable('@' . $now),
        ]);

        return new PreviewAddress($urls, $encryptor, $clock, self::LIFETIME);
    }

    /**
     * The request an address is asked with
     */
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
