<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidPreviewVisitException;
use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewVisitFactoryInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The address a menu's draft is rendered at, written by the screen that edits the menu and read back by the render
 *
 * It names the menu, the store view whose catalogue the draft is written from, the origin of the document that
 * shows the render, and the instant after which it is no longer answered. The store view is named twice: once the
 * way the platform switches store views, so that the request resolves to it and the render follows it in
 * everything — the catalogue's names, the addresses of its categories, the theme family and the script adapter —
 * and once among the signed facts, so that an address can only be asked for the store view it was written for.
 *
 * The screen signs those facts with the secret of the installation, and an address whose signature does not hold
 * names nothing at all: no menu and no origin. A draft is a version nobody has published, and this is a route with
 * no admin session and no permission behind it, so only an address a screen of this installation wrote is answered,
 * and nothing is read or rendered before the signature holds. The end of its life is one of the signed facts: an
 * address that has been in a browser's history, a proxy's log or a referrer is then a read of a draft for as long
 * as a person edits it and no longer, rather than for ever.
 *
 * It may also name the visit the draft is rendered as: a customer group, a day, a page type, a category and a CMS page,
 * each one of the signed facts. An address without them names the plainest visit, as one written before there was a
 * choice. The visit is checked when the address is written — a visit no page view could be is refused there, so a
 * screen learns at once which of its choices is wrong — and again when it is read, where any failure names nothing.
 * The page types are the registry's; which of them a category or a CMS page belongs to is the display rules' concern,
 * which simply find no such fact on a page that does not have it.
 *
 * The signature covers the facts and not the route, so the same facts signed once are answered at two addresses: the
 * page that draws the draft in the store view's header, and the menu alone that page's script fetches to swap in a
 * newer draft. The two share one permission and one end of life. Either may also carry the token a draft on the
 * editor's screen is kept under, which is no signed fact: the token is a permission of its own, and a token that is
 * not live draws nothing kept.
 */
class PreviewAddress implements PreviewAddressInterface
{
    private const ROUTE = 'mega_menu/preview/index';
    private const FRAGMENT_ROUTE = 'mega_menu/preview/fragment';
    private const DRAFT = 'draft';
    private const MENU = 'menu';
    private const STORE = 'store';
    private const ORIGIN = 'origin';
    private const UNTIL = 'until';
    private const GROUP = 'group';
    private const DAY = 'day';
    private const PAGE = 'page';
    private const CATEGORY = 'cat';
    private const CMS_PAGE = 'cms';
    private const SIGNATURE = 'sig';

    /**
     * The facts the signature covers, in the order it covers them
     */
    private const FACTS = [
        self::MENU,
        self::STORE,
        self::ORIGIN,
        self::UNTIL,
        self::GROUP,
        self::DAY,
        self::PAGE,
        self::CATEGORY,
        self::CMS_PAGE,
    ];

    /**
     * The facts of the visit the draft is rendered as; an address carrying none names the plainest visit
     */
    private const VISIT = [self::GROUP, self::DAY, self::PAGE, self::CATEGORY, self::CMS_PAGE];

    /**
     * What separates one fact from the next in the text that is signed, and a fact's name from its value
     *
     * Neither can stand in a fact a screen writes, and the text holds every fact under its own name, so one text
     * belongs to one set of facts: a signature cannot be read as covering a value moved to another field.
     */
    private const BETWEEN_FACTS = "\n";
    private const AFTER_NAME = '=';

    /**
     * A row id of this installation: a positive whole number
     */
    private const ROW_ID = '/^[1-9][0-9]{0,9}$/';

    /**
     * A customer group of this installation: a whole number, 0 being a visitor who has not signed in
     */
    private const GROUP_ID = '/^(?:0|[1-9][0-9]{0,9})$/';

    /**
     * A day, `Y-m-d`, before the calendar is asked whether it has it
     */
    private const DAY_SHAPE = '/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/';

    /**
     * The identifier of a CMS page: letters, digits, and the dash, underscore, dot and slash an address path holds,
     * starting with a letter or a digit
     */
    private const CMS_IDENTIFIER = '#^[A-Za-z0-9][A-Za-z0-9._/-]{0,99}$#';

    /**
     * An instant, as the seconds since the epoch
     */
    private const INSTANT = '/^[1-9][0-9]{0,18}$/';

    /**
     * The origin of a document: a scheme the browser serves pages over, a host, and a port where it is not the
     * scheme's own
     *
     * It is read as strictly as it is written, because the render tells that origin what a visitor did in it: an
     * origin that is no origin would be a message sent to whoever asked for it.
     */
    private const ORIGIN_OF_A_DOCUMENT = '#^https?://[A-Za-z0-9.-]+(?::[0-9]{1,5})?$#';
    private const ORIGIN_LENGTH = 255;

    /**
     * @param UrlInterface $urls The addresses of the storefront, so that a screen of the admin writing one names
     *        the store view's own pages and not the admin's
     * @param EncryptorInterface $encryptor Signs and checks with the installation's encryption key
     * @param UtcClockInterface $clock
     * @param PageTypesInterface $pageTypes The page types a visit may be of
     * @param PreviewVisitFactoryInterface $visits Creates the visit an address names
     * @param StoreManagerInterface $stores The store views an address may switch the storefront to
     * @param int $lifetime How long an address is answered for, in seconds
     */
    public function __construct(
        private readonly UrlInterface $urls,
        private readonly EncryptorInterface $encryptor,
        private readonly UtcClockInterface $clock,
        private readonly PageTypesInterface $pageTypes,
        private readonly PreviewVisitFactoryInterface $visits,
        private readonly StoreManagerInterface $stores,
        private readonly int $lifetime = 43200
    ) {
    }

    /**
     * @inheritDoc
     */
    public function urlOf(
        int $menuId,
        int $storeId,
        string $editorOrigin,
        ?PreviewVisitInterface $as = null
    ): string {
        $facts = [
            self::MENU => (string)$menuId,
            self::STORE => (string)$storeId,
            self::ORIGIN => $editorOrigin,
            self::UNTIL => (string)($this->clock->now()->getTimestamp() + $this->lifetime),
        ] + ($as === null ? [] : $this->factsOfVisit($as));

        return $this->addressOf(self::ROUTE, $facts, $this->signatureOf($facts), $storeId);
    }

    /**
     * Get the address of the menu alone, for the page a request asks for
     *
     * It carries the facts the request carries and their signature as they are, the end of their life included, so
     * it is answered for exactly as long as the page is, and names no draft token: the script of the page adds the
     * token of the draft it swaps in.
     *
     * @param RequestInterface $request
     * @param int $storeId The store view the request resolved to
     * @return string|null Null when the request asks for nothing this installation signed
     */
    public function fragmentOf(RequestInterface $request, int $storeId): ?string
    {
        if ($this->askedOf($request, $storeId) === null) {
            return null;
        }
        $facts = [];
        foreach (self::FACTS as $fact) {
            $value = $request->getParam($fact);
            $facts[$fact] = is_string($value) ? $value : '';
        }
        $signature = $request->getParam(self::SIGNATURE);

        return $this->addressOf(self::FRAGMENT_ROUTE, $facts, is_string($signature) ? $signature : '', $storeId);
    }

    /**
     * Get the token of the draft on the editor's screen an address asks for
     *
     * @param RequestInterface $request
     * @return string|null Null when it carries none, or carries something other than a text
     */
    public function draftOf(RequestInterface $request): ?string
    {
        $token = $request->getParam(self::DRAFT);

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * The address of a route of the storefront, carrying a set of facts and their signature
     *
     * @param string $route
     * @param array<string,string> $facts
     * @param string $signature
     * @param int $storeId
     * @return string
     */
    private function addressOf(string $route, array $facts, string $signature, int $storeId): string
    {
        $query = array_filter($facts, static fn (string $value): bool => $value !== '')
            + [self::SIGNATURE => $signature];

        return $this->urls->getUrl($route, [
            '_query' => $query,
            '_nosid' => true,
            // The store view itself, not its id: the switch the address carries is written from the scope's code,
            // and a scope given as an id is read as the store view of the request that writes the address.
            '_scope' => $this->stores->getStore($storeId),
            '_scope_to_url' => true,
        ]);
    }

    /**
     * Get the menu an address names, the origin it answers to and the visit it is rendered as
     *
     * @param RequestInterface $request
     * @param int $storeId The store view the request resolved to
     * @return array{int, string, PreviewVisitInterface|null}|null The menu, the origin of the document that shows
     *         the render, and the visit — null for the plainest one; null for an address this installation did not
     *         sign, one whose life is over, one written for another store view, and one holding a fact in a form no
     *         screen writes, a page type included that is listed no longer
     */
    public function askedOf(RequestInterface $request, int $storeId): ?array
    {
        if (!$this->isSigned($request)) {
            return null;
        }
        $menu = $request->getParam(self::MENU);
        $store = $request->getParam(self::STORE);
        $origin = $request->getParam(self::ORIGIN);
        $until = $request->getParam(self::UNTIL);
        if (!$this->isRowId($menu) || !$this->isRowId($store) || !$this->isInstant($until)) {
            return null;
        }
        if ((int)$store !== $storeId || (int)$until < $this->clock->now()->getTimestamp()) {
            return null;
        }
        if (!$this->isOrigin($origin)) {
            return null;
        }
        $visit = $this->visitFactsOf($request);
        $namesAVisit = implode('', $visit) !== '';
        if ($namesAVisit && !$this->isVisit($visit)) {
            return null;
        }

        return [(int)$menu, $origin, $namesAVisit ? $this->visitOf($visit) : null];
    }

    /**
     * The facts of a visit, as an address carries them, checked
     *
     * @param PreviewVisitInterface $visit
     * @return array<string,string> '' for a category or a CMS page the visit has none of
     * @throws InvalidPreviewVisitException When the visit is one no page view could be
     */
    private function factsOfVisit(PreviewVisitInterface $visit): array
    {
        $category = $visit->getCategoryId();
        $cmsPage = $visit->getCmsPage();
        $facts = [
            self::GROUP => (string)$visit->getCustomerGroupId(),
            self::DAY => $visit->getDate(),
            self::PAGE => $visit->getPageType(),
            self::CATEGORY => $category === null ? '' : (string)$category,
            self::CMS_PAGE => $cmsPage ?? '',
        ];
        $holds = [
            InvalidPreviewVisitException::CUSTOMER_GROUP => $this->isGroupId($facts[self::GROUP]),
            InvalidPreviewVisitException::DATE => $this->isDay($facts[self::DAY]),
            InvalidPreviewVisitException::PAGE_TYPE => $this->isPageType($facts[self::PAGE]),
            InvalidPreviewVisitException::CATEGORY => $category === null || $this->isCategoryId($facts[self::CATEGORY]),
            InvalidPreviewVisitException::CMS_PAGE => $cmsPage === null || $this->isCmsPage($cmsPage),
        ];
        foreach ($holds as $fact => $held) {
            if (!$held) {
                throw new InvalidPreviewVisitException(
                    $fact,
                    sprintf('The %s of the visit a draft is rendered as is one no page view could have.', $fact)
                );
            }
        }

        return $facts;
    }

    /**
     * The facts of the visit an address carries, '' for each it does not
     *
     * Read once the signature holds, which it does only for facts given as texts.
     *
     * @param RequestInterface $request
     * @return array<string,string>
     */
    private function visitFactsOf(RequestInterface $request): array
    {
        $facts = [];
        foreach (self::VISIT as $fact) {
            $value = $request->getParam($fact);
            $facts[$fact] = is_string($value) ? $value : '';
        }

        return $facts;
    }

    /**
     * Whether the facts an address carries are those of a visit some page view could be
     *
     * @param array<string,string> $facts
     * @return bool
     */
    private function isVisit(array $facts): bool
    {
        $category = $facts[self::CATEGORY] ?? '';
        $cmsPage = $facts[self::CMS_PAGE] ?? '';

        return $this->isGroupId($facts[self::GROUP] ?? '')
            && $this->isDay($facts[self::DAY] ?? '')
            && $this->isPageType($facts[self::PAGE] ?? '')
            && ($category === '' || $this->isCategoryId($category))
            && ($cmsPage === '' || $this->isCmsPage($cmsPage));
    }

    /**
     * The visit the checked facts of an address name
     *
     * @param array<string,string> $facts
     * @return PreviewVisitInterface
     */
    private function visitOf(array $facts): PreviewVisitInterface
    {
        $category = $facts[self::CATEGORY] ?? '';
        $cmsPage = $facts[self::CMS_PAGE] ?? '';

        return $this->visits->create(
            (int)($facts[self::GROUP] ?? 0),
            $facts[self::DAY] ?? '',
            $facts[self::PAGE] ?? '',
            $category === '' ? null : (int)$category,
            $cmsPage === '' ? null : $cmsPage
        );
    }

    /**
     * Whether the facts of an address carry the signature this installation gives them
     *
     * It is the first thing the reader asks, so that an address nobody's screen wrote costs a hash and nothing
     * else. The signature is compared in constant time, which tells nothing about how much of a wrong one is
     * right.
     *
     * @param RequestInterface $request
     * @return bool
     */
    private function isSigned(RequestInterface $request): bool
    {
        $given = $request->getParam(self::SIGNATURE);
        if (!is_string($given)) {
            return false;
        }
        $facts = [];
        foreach (self::FACTS as $fact) {
            $value = $request->getParam($fact);
            if ($value !== null && !is_string($value)) {
                return false;
            }
            $facts[$fact] = $value ?? '';
        }

        return hash_equals($this->signatureOf($facts), $given);
    }

    /**
     * The signature of a set of facts
     *
     * Every fact stands in the signed text under its own name and in one order, whether the address carries it or
     * not, so that one signature belongs to one address.
     *
     * @param array<string,string> $facts
     * @return string
     */
    private function signatureOf(array $facts): string
    {
        $signed = [];
        foreach (self::FACTS as $fact) {
            $signed[] = $fact . self::AFTER_NAME . ($facts[$fact] ?? '');
        }

        return $this->encryptor->hash(implode(self::BETWEEN_FACTS, $signed));
    }

    /**
     * Whether a value is a row id of this installation
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true string $value
     */
    private function isRowId(mixed $value): bool
    {
        return is_string($value) && preg_match(self::ROW_ID, $value) === 1;
    }

    /**
     * Whether a text is a customer group of this installation
     *
     * @param string $value
     * @return bool
     */
    private function isGroupId(string $value): bool
    {
        return preg_match(self::GROUP_ID, $value) === 1;
    }

    /**
     * Whether a text is the id of a category of this installation
     *
     * @param string $value
     * @return bool
     */
    private function isCategoryId(string $value): bool
    {
        return preg_match(self::ROW_ID, $value) === 1;
    }

    /**
     * Whether a text is a day the calendar has, `Y-m-d`
     *
     * @param string $value
     * @return bool
     */
    private function isDay(string $value): bool
    {
        return preg_match(self::DAY_SHAPE, $value, $parts) === 1
            && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
    }

    /**
     * Whether a text is a page type the registry lists, or '' for no particular page
     *
     * @param string $value
     * @return bool
     */
    private function isPageType(string $value): bool
    {
        return $value === '' || array_key_exists($value, $this->pageTypes->all());
    }

    /**
     * Whether a text is the identifier a CMS page can have
     *
     * @param string $value
     * @return bool
     */
    private function isCmsPage(string $value): bool
    {
        return preg_match(self::CMS_IDENTIFIER, $value) === 1;
    }

    /**
     * Whether a value is an instant
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true string $value
     */
    private function isInstant(mixed $value): bool
    {
        return is_string($value) && preg_match(self::INSTANT, $value) === 1;
    }

    /**
     * Whether a value is the origin of a document
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true string $value
     */
    private function isOrigin(mixed $value): bool
    {
        return is_string($value)
            && strlen($value) <= self::ORIGIN_LENGTH
            && preg_match(self::ORIGIN_OF_A_DOCUMENT, $value) === 1;
    }
}
