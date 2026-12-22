<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\ViewModel;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PartIconDrawings;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RenderedRequest;
use Hryvinskyi\MegaMenuFrontend\Model\Render\StoreChoices;
use Hryvinskyi\MegaMenuFrontend\ViewModel\DrawerFoot;
use Magento\Customer\Model\Url as CustomerUrls;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The foot of the drawer leads a visitor to signing in, and a customer who has signed in to their account
 */
class DrawerFootTest extends TestCase
{
    /**
     * @return array<string, array{bool, array{string, string}}>
     */
    public static function visitors(): array
    {
        return [
            'signed in' => [true, ['Account', 'the account']],
            'not signed in' => [false, ['Sign in', 'the sign-in page']],
        ];
    }

    /**
     * @param array{string, string} $expected The words and the address
     */
    #[DataProvider('visitors')]
    public function testItLeadsToTheAccountOrToSigningIn(bool $signedIn, array $expected): void
    {
        $foot = new DrawerFoot(
            $this->createConfiguredStub(RenderedRequest::class, ['isSignedIn' => $signedIn]),
            $this->createConfiguredStub(CustomerUrls::class, [
                'getAccountUrl' => 'the account',
                'getLoginUrl' => 'the sign-in page',
            ]),
            $this->createStub(StoreChoices::class),
            $this->createStub(PartIconDrawings::class)
        );

        self::assertSame($expected, [$foot->getAccountLabel(), $foot->getAccountUrl()]);
    }
}
