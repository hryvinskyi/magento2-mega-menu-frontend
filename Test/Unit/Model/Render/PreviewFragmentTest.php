<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenu\Model\Visit\PreviewVisit;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAddress;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewFragment;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewRender;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RenderedRequest;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\TestCase;

/**
 * The menu alone, for the draft on an editor's screen: drawn for a signed address only, from the draft kept under the
 * token the address carries and never from the saved draft, as the visit and for the store view the address names
 *
 * @phpstan-type Answer array{nav: string, bottom: string, styles: string, hidden: list<string>}
 */
class PreviewFragmentTest extends TestCase
{
    private const MENU = 7;
    private const STORE = 3;
    private const ORIGIN = 'https://admin.shop.test';
    private const TOKEN = 'aa11bb22cc33dd44ee55ff66aa11bb22cc33dd44ee55ff66aa11bb22cc33dd44';

    public function testAnAddressThisInstallationDidNotSignIsNotAddressed(): void
    {
        $fragment = $this->fragment(signed: false, token: self::TOKEN);

        self::assertSame(['addressed' => false, 'answer' => null], $this->read($fragment));
    }

    public function testAnAddressCarryingNoTokenAnswersNoMenu(): void
    {
        self::assertSame(['addressed' => true, 'answer' => null], $this->read($this->fragment(token: null)));
    }

    public function testATokenNoLongerKeptAnswersNoMenu(): void
    {
        $fragment = $this->fragment(token: str_repeat('0', 64));

        self::assertSame(['addressed' => true, 'answer' => null], $this->read($fragment));
    }

    public function testAKeptDraftIsDrawnAsTheVisitAndForTheStoreViewTheAddressNames(): void
    {
        self::assertSame(
            [
                'addressed' => true,
                'answer' => [
                    'nav' => 'the kept menu, as 2026-12-24, in 3',
                    'bottom' => 'its bottom bar',
                    'styles' => '.kept{}',
                    'hidden' => ['i_trade'],
                ],
            ],
            $this->read($this->fragment(token: self::TOKEN))
        );
    }

    public function testAStoreViewThatShowsNoMenuIsAnsweredAnEmptyMenu(): void
    {
        self::assertSame(
            ['addressed' => true, 'answer' => ['nav' => '', 'bottom' => '', 'styles' => '', 'hidden' => []]],
            $this->read($this->fragment(token: self::TOKEN, enabled: false))
        );
    }

    /**
     * Whether a fragment is addressed, and what it answers
     *
     * @return array{addressed: bool, answer: Answer|null}
     */
    private function read(PreviewFragment $fragment): array
    {
        return ['addressed' => $fragment->isAddressed(), 'answer' => $fragment->answer()];
    }

    /**
     * The fragment of a request whose address names the menu, the store view and a visit, over a draft of the menu
     * kept under the token of this test for that store view
     *
     * @param bool $signed Whether the address is one this installation signed
     * @param string|null $token The token the address carries
     * @param bool $enabled Whether the store view shows the menu
     */
    private function fragment(bool $signed = true, ?string $token = self::TOKEN, bool $enabled = true): PreviewFragment
    {
        $visit = (new PreviewVisit())->withVisit(2, '2026-12-24', '', null, null);
        $request = $this->createStub(RequestInterface::class);
        $address = $this->createStub(PreviewAddress::class);
        $address->method('askedOf')->willReturnCallback(
            static fn (RequestInterface $asked, int $storeId): ?array
                => $signed && $asked === $request && $storeId === self::STORE
                    ? [self::MENU, self::ORIGIN, $visit]
                    : null
        );
        $address->method('draftOf')->willReturnCallback(
            static fn (RequestInterface $asked): ?string => $asked === $request ? $token : null
        );
        $rendered = $this->createConfiguredStub(RenderedRequest::class, ['storeId' => self::STORE]);
        $config = $this->createStub(MenuSwitchInterface::class);
        $config->method('isEnabled')->willReturnCallback(
            static fn (int $storeId): bool => $enabled && $storeId === self::STORE
        );
        $keptMenu = $this->createConfiguredStub(WrittenMenuInterface::class, ['getName' => 'the kept menu']);
        $kept = $this->createStub(KeptDraftMenuInterface::class);
        $kept->method('editedMenuOf')->willReturnCallback(
            static fn (string $asked, int $menuId, int $storeId): ?WrittenMenuInterface
                => [$asked, $menuId, $storeId] === [self::TOKEN, self::MENU, self::STORE] ? $keptMenu : null
        );
        $render = $this->createStub(PreviewRender::class);
        $render->method('fragmentOf')->willReturnCallback(
            static fn (WrittenMenuInterface $menu, ?PreviewVisitInterface $as, int $storeId): array => [
                'nav' => sprintf('%s, as %s, in %d', $menu->getName(), $as?->getDate() ?? 'nobody', $storeId),
                'bottom' => 'its bottom bar',
                'styles' => '.kept{}',
                'hidden' => ['i_trade'],
            ]
        );

        return new PreviewFragment($request, $rendered, $address, $config, $kept, $render);
    }
}
