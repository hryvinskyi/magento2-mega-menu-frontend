<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\StoreChoices;
use Magento\Directory\Model\Currency as Rates;
use Magento\Framework\Currency;
use Magento\Framework\Locale\CurrencyInterface;
use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\Url\EncoderInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Store\ViewModel\SwitcherUrlProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

/**
 * The language and the currency a visitor reads the shop in, and the others they can change to
 *
 * A shop of one store view is named by its language; of several, by the store view, which is what the visitor picks.
 * A choice is given only when there is something to choose: another active store view, another currency with a rate.
 */
class StoreChoicesTest extends TestCase
{
    public function testAShopOfOneStoreViewIsNamedByItsLanguageAndOffersNothingToChoose(): void
    {
        $choices = $this->choices([$this->store(1, 'Default Store View')], ['EUR' => 1.0], 'uk_UA');

        self::assertSame(
            ['Українська', 'EUR', [], []],
            [$choices->language(), $choices->currency(), $choices->languages(), $choices->currencies()]
        );
    }

    public function testEachActiveStoreViewOfTheStoreIsOfferedInItsOrderAndTheVisitorsIsMarked(): void
    {
        $choices = $this->choices([
            $this->store(1, 'English', 20),
            $this->store(2, 'Deutsch', 10),
            $this->store(3, 'Draft', 5, false),
        ], ['EUR' => 1.0]);

        self::assertSame(
            ['English', [
                ['label' => 'Deutsch', 'url' => 'to store 2', 'current' => false],
                ['label' => 'English', 'url' => 'to store 1', 'current' => true],
            ]],
            [$choices->language(), $choices->languages()]
        );
    }

    /**
     * @return array<string, array{array<string, float|false>, list<array{label: string, url: string, current: bool}>}>
     */
    public static function currencies(): array
    {
        return [
            'two with a rate' => [
                ['EUR' => 1.0, 'USD' => 1.1],
                [
                    ['label' => 'EUR · name of EUR', 'url' => 'to EUR and back to here', 'current' => true],
                    ['label' => 'USD · name of USD', 'url' => 'to USD and back to here', 'current' => false],
                ],
            ],
            'the other one has no rate' => [['EUR' => 1.0, 'USD' => false], []],
        ];
    }

    /**
     * @param array<string, float|false> $rates
     * @param list<array{label: string, url: string, current: bool}> $expected
     */
    #[DataProvider('currencies')]
    public function testACurrencyIsOfferedWhenThereIsARateForItAndAnotherToChooseFrom(
        array $rates,
        array $expected
    ): void {
        self::assertSame($expected, $this->choices([$this->store(1, 'English')], $rates)->currencies());
    }

    /**
     * @param non-empty-list<Store&Stub> $stores The visitor's store view first
     * @param array<string, float|false> $rates Currency code → its rate; the visitor's first
     */
    private function choices(array $stores, array $rates, string $locale = 'en_US'): StoreChoices
    {
        $current = $stores[0];
        $base = $this->createStub(Rates::class);
        $base->method('getRate')->willReturnCallback(static fn (string $code): float|false => $rates[$code]);
        $current->method('getBaseCurrency')->willReturn($base);
        $current->method('getAvailableCurrencyCodes')->willReturn(array_keys($rates));
        $current->method('getCurrentCurrencyCode')->willReturn(array_key_first($rates));

        $switcher = $this->createStub(SwitcherUrlProvider::class);
        $switcher->method('getTargetStoreRedirectUrl')
            ->willReturnCallback(static fn (Store $store): string => 'to store ' . (int)$store->getId());
        $names = $this->createStub(CurrencyInterface::class);
        $names->method('getCurrency')->willReturnCallback(
            fn (string $code): Currency => $this->createConfiguredStub(
                Currency::class,
                ['getName' => 'name of ' . $code]
            )
        );
        $urls = $this->createStub(UrlInterface::class);
        $urls->method('getCurrentUrl')->willReturn('here');
        $urls->method('getUrl')->willReturnCallback(
            static fn (string $route, array $params): string => sprintf(
                'to %s and back to %s',
                is_string($params['currency']) ? $params['currency'] : '',
                is_string($params['uenc']) ? $params['uenc'] : ''
            )
        );
        $encoder = $this->createStub(EncoderInterface::class);
        $encoder->method('encode')->willReturnArgument(0);

        return new StoreChoices(
            $this->createConfiguredStub(
                StoreManagerInterface::class,
                ['getStore' => $current, 'getStores' => [...$stores, $this->store(9, 'Of another store', group: 2)]]
            ),
            $switcher,
            $urls,
            $encoder,
            $names,
            $this->createConfiguredStub(ResolverInterface::class, ['getLocale' => $locale])
        );
    }

    private function store(int $id, string $name, int $order = 0, bool $active = true, int $group = 1): Store&Stub
    {
        return $this->createConfiguredStub(Store::class, [
            'getId' => $id,
            'getName' => $name,
            'getData' => $order,
            'isActive' => $active,
            'getStoreGroupId' => $group,
        ]);
    }
}
