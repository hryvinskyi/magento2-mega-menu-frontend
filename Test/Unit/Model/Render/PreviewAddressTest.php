<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Visit\PreviewVisit;
use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidPreviewVisitException;
use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewVisitFactoryInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAddress;
use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface as SignedVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;
use Hryvinskyi\StorefrontPreview\Api\PreviewVisitFactoryInterface as SignedVisitFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\SignedAddressFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\SignedAddressInterface;
use Hryvinskyi\StorefrontPreview\Model\Address\DraftAddress;
use Hryvinskyi\StorefrontPreview\Model\Address\SignedAddress;
use Hryvinskyi\StorefrontPreview\Model\Address\SignedPreview;
use Hryvinskyi\StorefrontPreview\Model\Address\SignedPreviewFactoryInterface;
use Hryvinskyi\StorefrontPreview\Model\Visit\PreviewVisit as SignedVisit;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The address a draft is previewed at: only an address this installation signed, whose life is not over and whose
 * store view is the one being answered, names a menu at all — and the visit it is rendered as, when it names one
 *
 * @phpstan-type VisitFacts array{group: int, day: string, page: string, cat: int|null, cms: string|null}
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

    /**
     * The page types the shop registers, as the registry lists them
     */
    private const PAGE_TYPES = ['home' => 'Home page', 'category' => 'Category page', 'cms' => 'CMS page'];

    /**
     * A visit with every fact an address can carry: Wholesale, a day, a category page, a category and a CMS page
     */
    private const VISIT = [
        'group' => 2,
        'day' => '2026-12-24',
        'page' => 'category',
        'cat' => 20,
        'cms' => 'about-us/team',
    ];

    public function testWhatTheEditorWritesIntoTheAddressTheRouteReadsBack(): void
    {
        $address = $this->address();

        $written = $this->requestOf($address->urlOf(self::MENU, self::STORE, self::ORIGIN));

        self::assertSame([self::MENU, self::ORIGIN, null], $this->read($address->askedOf($written, self::STORE)));
    }

    /**
     * @return array<string, array{VisitFacts}>
     */
    public static function visits(): array
    {
        return [
            'a visit with every fact' => [self::VISIT],
            'a visit of no particular page, with no category and no CMS page' => [
                ['group' => 0, 'day' => '2027-01-01', 'page' => '', 'cat' => null, 'cms' => null],
            ],
        ];
    }

    /**
     * @param VisitFacts $visit
     */
    #[DataProvider('visits')]
    public function testTheVisitTheEditorWritesIntoTheAddressIsTheVisitTheRouteReadsBack(array $visit): void
    {
        $address = $this->address();

        $written = $this->requestOf($address->urlOf(self::MENU, self::STORE, self::ORIGIN, $this->visit($visit)));

        self::assertSame([self::MENU, self::ORIGIN, $visit], $this->read($address->askedOf($written, self::STORE)));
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
            'the customer group changed after it was signed' => ['group', '1', self::STORE],
            'the day changed after it was signed' => ['day', '2026-12-25', self::STORE],
            'the page type changed after it was signed' => ['page', 'cms', self::STORE],
            'the category changed after it was signed' => ['cat', '21', self::STORE],
            'the CMS page changed after it was signed' => ['cms', 'contact', self::STORE],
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
        $query = $this->queryOf($address->urlOf(self::MENU, self::STORE, self::ORIGIN, $this->visit(self::VISIT)));

        $forged = $this->requestWith($this->changed($query, $field, $value));

        self::assertNull($address->askedOf($forged, $storeId));
    }

    /**
     * @return array<string, array{int, array{int, string, null}|null}>
     */
    public static function lifetimes(): array
    {
        return [
            'the last instant of its life' => [self::LIFETIME, [self::MENU, self::ORIGIN, null]],
            'the instant after its life' => [self::LIFETIME + 1, null],
        ];
    }

    /**
     * @param array{int, string, null}|null $read
     */
    #[DataProvider('lifetimes')]
    public function testAnAddressIsReadUntilTheEndOfItsLifeAndNoLonger(int $secondsLater, ?array $read): void
    {
        $written = $this->requestOf(
            $this->address()->urlOf(self::MENU, self::STORE, self::ORIGIN)
        );

        $asked = $this->address(self::KEY, self::WRITTEN_AT + $secondsLater)->askedOf($written, self::STORE);

        self::assertSame($read, $this->read($asked));
    }

    public function testAnAddressIsWrittenWithTheAddressBuilderTheShopNames(): void
    {
        $address = $this->address(urls: $this->urlsOf('https://preview.shop.test/'));

        self::assertStringStartsWith(
            'https://preview.shop.test/mega_menu/preview/index/?',
            $address->urlOf(self::MENU, self::STORE, self::ORIGIN)
        );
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
     * @return array<string, array{VisitFacts, string}>
     */
    public static function visitsNoAddressCarries(): array
    {
        return [
            'a day the calendar does not have' => [['day' => '2026-02-30'] + self::VISIT, 'date'],
            'a page type the registry does not list' => [['page' => 'nope'] + self::VISIT, 'pageType'],
            'a category that is no id' => [['cat' => 0] + self::VISIT, 'categoryId'],
            'a CMS page identifier with a character no identifier holds' => [
                ['cms' => 'about us'] + self::VISIT,
                'cmsPage',
            ],
            'an empty CMS page identifier' => [['cms' => ''] + self::VISIT, 'cmsPage'],
            'a CMS page identifier that ends in a line break' => [['cms' => "about-us\n"] + self::VISIT, 'cmsPage'],
            'a customer group that is no group' => [['group' => -1] + self::VISIT, 'customerGroupId'],
        ];
    }

    /**
     * @param VisitFacts $visit
     */
    #[DataProvider('visitsNoAddressCarries')]
    public function testAnAddressIsNotWrittenForAVisitNoPageViewCouldBe(array $visit, string $fact): void
    {
        try {
            $this->address()->urlOf(self::MENU, self::STORE, self::ORIGIN, $this->visit($visit));
            self::fail('The address was written');
        } catch (InvalidPreviewVisitException $refused) {
            self::assertSame($fact, $refused->getFact());
        }
    }

    public function testAnAddressNamesNothingOnceItsPageTypeIsListedNoLonger(): void
    {
        $written = $this->requestOf(
            $this->address()->urlOf(self::MENU, self::STORE, self::ORIGIN, $this->visit(self::VISIT))
        );

        $asked = $this->address(self::KEY, self::WRITTEN_AT, ['home' => 'Home page'])->askedOf($written, self::STORE);

        self::assertNull($asked);
    }

    public function testTheMenuAloneIsAddressedWithTheSignedFactsOfThePageAndTheEndOfTheirLife(): void
    {
        $page = $this->address()->urlOf(self::MENU, self::STORE, self::ORIGIN, $this->visit(self::VISIT));
        $later = $this->address(self::KEY, self::WRITTEN_AT + self::LIFETIME - 1);

        $fragment = (string)$later->fragmentOf($this->requestOf($page), self::STORE);

        self::assertSame(
            [
                'route' => 'mega_menu/preview/fragment',
                'facts' => $this->queryOf($page),
                'read back' => [self::MENU, self::ORIGIN, self::VISIT],
            ],
            [
                'route' => trim((string)parse_url($fragment, PHP_URL_PATH), '/'),
                'facts' => $this->queryOf($fragment),
                'read back' => $this->read($later->askedOf($this->requestOf($fragment), self::STORE)),
            ]
        );
    }

    public function testAPageThisInstallationDidNotSignAddressesNoMenuAlone(): void
    {
        $address = $this->address();
        $query = $this->queryOf($address->urlOf(self::MENU, self::STORE, self::ORIGIN));

        self::assertNull($address->fragmentOf($this->requestWith(['menu' => '8'] + $query), self::STORE));
    }

    /**
     * @return array<string, array{mixed, string|null}>
     */
    public static function draftsAskedFor(): array
    {
        return [
            'a token' => [str_repeat('ab', 32), str_repeat('ab', 32)],
            'a token given as a list' => [[str_repeat('ab', 32)], null],
        ];
    }

    #[DataProvider('draftsAskedFor')]
    public function testTheDraftAnAddressAsksForIsTheTextItCarriesAsItsToken(mixed $given, ?string $asked): void
    {
        self::assertSame($asked, $this->address()->draftOf($this->requestWith(['draft' => $given])));
    }

    /**
     * What an address names, with the visit as the facts it holds
     *
     * @param array{int, string, PreviewVisitInterface|null}|null $asked
     * @return array{int, string, VisitFacts|null}|null
     */
    private function read(?array $asked): ?array
    {
        if ($asked === null) {
            return null;
        }
        [$menu, $origin, $visit] = $asked;

        return [$menu, $origin, $visit === null ? null : [
            'group' => $visit->getCustomerGroupId(),
            'day' => $visit->getDate(),
            'page' => $visit->getPageType(),
            'cat' => $visit->getCategoryId(),
            'cms' => $visit->getCmsPage(),
        ]];
    }

    /**
     * @param VisitFacts $facts
     */
    private function visit(array $facts): PreviewVisitInterface
    {
        return (new PreviewVisit())
            ->withVisit($facts['group'], $facts['day'], $facts['page'], $facts['cat'], $facts['cms']);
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

    /**
     * @param array<string, string> $pageTypes The page types the registry lists, code → name
     */
    private function address(
        string $key = self::KEY,
        int $now = self::WRITTEN_AT,
        array $pageTypes = self::PAGE_TYPES,
        ?UrlInterface $urls = null
    ): PreviewAddress {
        $types = $this->createConfiguredStub(PageTypesInterface::class, ['all' => $pageTypes]);
        $visits = $this->createStub(PreviewVisitFactoryInterface::class);
        $visits->method('create')->willReturnCallback(
            static fn (int $group, string $day, string $page, ?int $category, ?string $cmsPage): PreviewVisitInterface
                => (new PreviewVisit())->withVisit($group, $day, $page, $category, $cmsPage)
        );
        $signedVisits = $this->createStub(SignedVisitFactoryInterface::class);
        $signedVisits->method('create')->willReturnCallback(
            static fn (int $group, string $day): SignedVisitInterface => (new SignedVisit())->withVisit($group, $day)
        );

        return new PreviewAddress(
            $urls ?? $this->urlsOf('https://shop.test/'),
            $types,
            $visits,
            $this->signers($key, $now, $signedVisits),
            $signedVisits,
            self::LIFETIME
        );
    }

    /**
     * An address builder whose addresses start with a base address
     */
    private function urlsOf(string $base): UrlInterface
    {
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getUrl')->willReturnCallback(
            static function (?string $route = null, ?array $parameters = null) use ($base): string {
                $query = is_array($parameters['_query'] ?? null) ? $parameters['_query'] : [];

                return $base . $route . '/?' . http_build_query($query);
            }
        );

        return $urls;
    }

    /**
     * The signers of an installation with this key, asked at this instant
     *
     * As in the shop, a signer nobody names an address builder for writes with one of its own.
     */
    private function signers(string $key, int $now, SignedVisitFactoryInterface $visits): SignedAddressFactoryInterface
    {
        $encryptor = $this->createStub(EncryptorInterface::class);
        $encryptor->method('hash')->willReturnCallback(
            static fn (string $data): string => hash_hmac('sha256', $data, $key)
        );
        $clock = $this->createConfiguredStub(UtcClockInterface::class, [
            'now' => new \DateTimeImmutable('@' . $now),
        ]);

        $stores = $this->createStub(StoreManagerInterface::class);
        $stores->method('getStore')->willReturn($this->createStub(StoreInterface::class));

        $previews = $this->createStub(SignedPreviewFactoryInterface::class);
        $previews->method('create')->willReturnCallback(
            static function (
                int $id,
                int $store,
                string $origin,
                ?SignedVisitInterface $as,
                array $facts
            ): SignedPreviewInterface {
                /** @var array<string, string> $facts */
                return (new SignedPreview())->withPreview($id, $store, $origin, $as, $facts);
            }
        );
        $ownUrls = $this->urlsOf('https://unnamed.test/');
        $signers = $this->createStub(SignedAddressFactoryInterface::class);
        $signers->method('create')->willReturnCallback(
            static function (
                string $route,
                string $subject,
                array $facts = [],
                int $lifetime = 43200,
                ?UrlInterface $urls = null
            ) use (
                $encryptor,
                $clock,
                $stores,
                $visits,
                $previews,
                $ownUrls
            ): SignedAddressInterface {
                /** @var list<string> $facts */
                return new SignedAddress(
                    $urls ?? $ownUrls,
                    $encryptor,
                    $clock,
                    $stores,
                    $visits,
                    $previews,
                    new DraftAddress(),
                    $route,
                    $subject,
                    $facts,
                    $lifetime
                );
            }
        );

        return $signers;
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
