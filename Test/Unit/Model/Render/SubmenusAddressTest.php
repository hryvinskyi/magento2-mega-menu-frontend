<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenusAddress;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The address the submenus are asked from: only an address this installation signed is read at all, what a page
 * writes into it is what the answer reads back, and every fact is read strictly, so a value no page writes never
 * selects a page, a menu or a print
 */
class SubmenusAddressTest extends TestCase
{
    /**
     * The query field that carries the signature of the facts
     */
    private const SIGNATURE = 'sig';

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
     * @return array<string, array{string, int|null, string|null, array{string, int|null, string|null}|null}>
     */
    public static function pages(): array
    {
        return [
            'a category page' => ['category', 12, null, ['category', 12, null]],
            'a CMS page' => ['cms', null, 'about-us/team.html', ['cms', null, 'about-us/team.html']],
            'a page type that is not registered' => ['checkout', null, null, null],
            'a CMS page identifier with a character no identifier has' => ['cms', null, 'about"us', null],
        ];
    }

    /**
     * @param array{string, int|null, string|null}|null $read
     */
    #[DataProvider('pages')]
    public function testThePageAnAddressNamesIsReadStrictly(
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage,
        ?array $read
    ): void {
        $address = $this->address();

        $written = $this->requestOf($address->urlOf('main-menu', '', $pageType, $categoryId, $cmsPage));

        self::assertSame($read, $address->pageOf($written));
    }

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function menus(): array
    {
        return [
            'an identifier' => ['main-menu-2', 'main-menu-2'],
            'a text that is no identifier' => ['Main menu', null],
            'no menu' => ['', null],
        ];
    }

    #[DataProvider('menus')]
    public function testTheMenuAnAddressNamesIsReadStrictly(string $written, ?string $code): void
    {
        $address = $this->address();

        $asked = $this->requestOf($address->urlOf($written, '', '', null, null));

        self::assertSame($code, $address->codeOf($asked));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function prints(): array
    {
        return [
            'a print placed by hand' => ['footer_menu-2', 'footer_menu-2'],
            'a text no print name holds' => ['footer menu', ''],
            'the header\'s print, which names none' => ['', ''],
        ];
    }

    #[DataProvider('prints')]
    public function testThePrintAnAddressNamesIsReadStrictly(string $written, string $print): void
    {
        $address = $this->address();

        $asked = $this->requestOf($address->urlOf('main-menu', $written, '', null, null));

        self::assertSame($print, $address->printNameOf($asked));
    }

    /**
     * @return array<string, array{string, string, int|null, string|null}>
     */
    public static function writtenAddresses(): array
    {
        return [
            'a print placed by hand on a page with every fact' => ['footer', 'category', 12, 'about-us'],
            'the header\'s print on a page of no type the rules know' => ['', '', null, null],
        ];
    }

    #[DataProvider('writtenAddresses')]
    public function testWhatAPageWritesIntoTheAddressTheAnswerReadsBack(
        string $print,
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage
    ): void {
        $address = $this->address();

        $written = $this->requestOf($address->urlOf('main-menu', $print, $pageType, $categoryId, $cmsPage));

        self::assertSame(
            ['main-menu', $print, [$pageType, $categoryId, $cmsPage]],
            [$address->codeOf($written), $address->printNameOf($written), $address->pageOf($written)]
        );
    }

    /**
     * Each way an address can fail to be one this installation wrote
     *
     * @return array<string, array{string, string|null}> The query field to change, and what to put in it
     */
    public static function forgeries(): array
    {
        return [
            'the menu changed after it was signed' => ['menu', 'other-menu'],
            'the print changed after it was signed' => ['print', 'header'],
            'the page type changed after it was signed' => ['type', 'cms'],
            'the category changed after it was signed' => ['category', '13'],
            'the CMS page changed after it was signed' => ['cms', 'about-them'],
            'a fact given as a list rather than a text' => ['category', self::AS_A_LIST],
            'no signature at all' => [self::SIGNATURE, null],
            'a signature cut short' => [self::SIGNATURE, self::CUT_SHORT],
            'the signature of another installation' => [self::SIGNATURE, self::OF_ANOTHER_INSTALLATION],
        ];
    }

    #[DataProvider('forgeries')]
    public function testAnAddressThisInstallationDidNotSignNamesNothing(string $field, ?string $value): void
    {
        $address = $this->address();
        $facts = ['main-menu', 'footer', 'category', 12, 'about-us'];
        $query = $this->queryOf($address->urlOf(...$facts));
        $forged = $this->requestWith($this->changed($query, $field, $value, $facts));

        self::assertSame(
            [null, '', null],
            [$address->codeOf($forged), $address->printNameOf($forged), $address->pageOf($forged)]
        );
    }

    /**
     * The query of a signed address with one field changed
     *
     * @param array<string, mixed> $query
     * @param array{string, string, string, int|null, string|null} $facts
     * @return array<string, mixed>
     */
    private function changed(array $query, string $field, ?string $value, array $facts): array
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
                $this->address('the key of another installation')->urlOf(...$facts)
            )[self::SIGNATURE] ?? '',
            default => $value,
        };

        return $query;
    }

    private function address(string $key = self::KEY): SubmenusAddress
    {
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static function (?string $route = null, ?array $parameters = null): string {
                $query = is_array($parameters['_query'] ?? null) ? $parameters['_query'] : [];

                return 'https://shop.test/' . $route . '/?' . http_build_query($query);
            }
        );
        $pageTypes = $this->createConfiguredStub(PageTypesInterface::class, [
            'all' => ['home' => 'Home page', 'category' => 'Category page', 'cms' => 'CMS page'],
        ]);
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, $key)
        );

        return new SubmenusAddress($urls, $pageTypes, $encryptor);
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
