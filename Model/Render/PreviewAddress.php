<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Preview\PreviewVisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidPreviewVisitException;
use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewVisitFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\PreviewVisitInterface as SignedVisitInterface;
use Hryvinskyi\StorefrontPreview\Api\Data\SignedPreviewInterface;
use Hryvinskyi\StorefrontPreview\Api\Exception\InvalidPreviewVisitException as InvalidSignedVisitException;
use Hryvinskyi\StorefrontPreview\Api\PreviewVisitFactoryInterface as SignedVisitFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\SignedAddressFactoryInterface;
use Hryvinskyi\StorefrontPreview\Api\SignedAddressInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\UrlInterface;

/**
 * The address a menu's draft is rendered at, written by the screen that edits the menu and read back by the render
 *
 * The signer writes and checks what every preview's address says: the menu, the store view, the origin of the document
 * that shows the render, the end of the address's life, and the customer group and the day of the visit. A draft is a
 * version nobody has published and its route has no admin session behind it, so an address whose signature does not
 * hold names nothing at all.
 *
 * This class adds the facts of a visit that only a menu asks about: the page type, the category and the CMS page. They
 * are signed with the rest. They are checked when the address is written, where a visit no page view could be is
 * refused, so a screen learns at once which of its choices is wrong, and again when it is read, where any failure
 * names nothing: a page type may be listed no longer. Which page types a category or a CMS page belongs to is the
 * display rules' concern, which simply find no such fact on a page that does not have it.
 *
 * The same facts are answered at two addresses: the page that draws the draft in the store view's header, and the menu
 * alone that page's script fetches to swap in a newer draft. The two share one signature and one end of life.
 */
class PreviewAddress implements PreviewAddressInterface
{
    private const ROUTE = 'mega_menu/preview/index';
    private const FRAGMENT_ROUTE = 'mega_menu/preview/fragment';
    private const MENU = 'menu';
    private const PAGE = 'page';
    private const CATEGORY = 'cat';
    private const CMS_PAGE = 'cms';

    /**
     * What the menu calls the facts of a visit the signer refuses
     */
    private const REFUSED = [
        InvalidSignedVisitException::CUSTOMER_GROUP => InvalidPreviewVisitException::CUSTOMER_GROUP,
        InvalidSignedVisitException::DAY => InvalidPreviewVisitException::DATE,
    ];

    /**
     * The id of a category: a positive whole number
     */
    private const CATEGORY_ID = '/^[1-9][0-9]{0,9}$/D';

    /**
     * The identifier of a CMS page: letters, digits, and the dash, underscore, dot and slash an address path holds,
     * starting with a letter or a digit
     */
    private const CMS_IDENTIFIER = '#^[A-Za-z0-9][A-Za-z0-9._/-]{0,99}$#D';

    /**
     * Writes and reads the signed addresses of the menus
     *
     * @var SignedAddressInterface
     */
    private readonly SignedAddressInterface $signed;

    /**
     * @param UrlInterface $urls The addresses of the storefront, so that a screen of the admin writing one names
     *        the store view's own pages and not the admin's
     * @param PageTypesInterface $pageTypes The page types a visit may be of
     * @param PreviewVisitFactoryInterface $visits Creates the visit an address names
     * @param SignedAddressFactoryInterface $signers
     * @param SignedVisitFactoryInterface $signedVisits Creates the part of a visit the signer writes
     * @param int $lifetime How long an address is answered for, in seconds
     */
    public function __construct(
        UrlInterface $urls,
        private readonly PageTypesInterface $pageTypes,
        private readonly PreviewVisitFactoryInterface $visits,
        SignedAddressFactoryInterface $signers,
        private readonly SignedVisitFactoryInterface $signedVisits,
        int $lifetime = 43200
    ) {
        $this->signed = $signers->create(
            self::ROUTE,
            self::MENU,
            [self::PAGE, self::CATEGORY, self::CMS_PAGE],
            $lifetime,
            $urls
        );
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
        if ($as === null) {
            return $this->signed->urlOf($menuId, $storeId, $editorOrigin);
        }
        $visit = $this->signedVisitOf($as);
        $category = $as->getCategoryId();
        $cmsPage = $as->getCmsPage();
        $facts = [self::PAGE => $as->getPageType()]
            + ($category === null ? [] : [self::CATEGORY => (string)$category])
            + ($cmsPage === null ? [] : [self::CMS_PAGE => $cmsPage]);
        $refused = $this->refusedOf($facts);
        if ($refused !== null) {
            throw new InvalidPreviewVisitException($refused, $this->refusalOf($refused));
        }

        return $this->signed->urlOf($menuId, $storeId, $editorOrigin, $visit, $facts);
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
        return $this->askedOf($request, $storeId) === null
            ? null
            : $this->signed->urlAt(self::FRAGMENT_ROUTE, $request, $storeId);
    }

    /**
     * Get the token of the draft on the editor's screen an address asks for
     *
     * @param RequestInterface $request
     * @return string|null Null when it carries none, or carries something other than a text
     */
    public function draftOf(RequestInterface $request): ?string
    {
        return $this->signed->draftOf($request);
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
        $signed = $this->signed->read($request, $storeId);
        if ($signed === null || $signed->getSubjectId() < 1 || $this->refusedOf($signed->getFacts()) !== null) {
            return null;
        }

        return [$signed->getSubjectId(), $signed->getEditorOrigin(), $this->visitOf($signed)];
    }

    /**
     * The part of a visit the signer writes: its customer group and its day
     *
     * @param PreviewVisitInterface $visit
     * @return SignedVisitInterface
     * @throws InvalidPreviewVisitException When no page view could have that group or that day
     */
    private function signedVisitOf(PreviewVisitInterface $visit): SignedVisitInterface
    {
        try {
            return $this->signedVisits->create($visit->getCustomerGroupId(), $visit->getDate());
        } catch (InvalidSignedVisitException $refusal) {
            $fact = self::REFUSED[$refusal->getFact()] ?? $refusal->getFact();
            throw new InvalidPreviewVisitException($fact, $this->refusalOf($fact));
        }
    }

    /**
     * What the log is told about a fact that is refused
     *
     * @param string $fact
     * @return string
     */
    private function refusalOf(string $fact): string
    {
        return sprintf('The %s of the visit a draft is rendered as is one no page view could have.', $fact);
    }

    /**
     * The first of the menu's own facts that no page view could have
     *
     * @param array<string,string> $facts The facts by their names in the address; one left out is a fact the visit
     *        does not have, and so is a page type of ''
     * @return string|null The name the menu calls it by; null when every one holds
     */
    private function refusedOf(array $facts): ?string
    {
        $page = $facts[self::PAGE] ?? '';
        $holds = [
            InvalidPreviewVisitException::PAGE_TYPE => $page === ''
                || array_key_exists($page, $this->pageTypes->all()),
            InvalidPreviewVisitException::CATEGORY => !isset($facts[self::CATEGORY])
                || preg_match(self::CATEGORY_ID, $facts[self::CATEGORY]) === 1,
            InvalidPreviewVisitException::CMS_PAGE => !isset($facts[self::CMS_PAGE])
                || preg_match(self::CMS_IDENTIFIER, $facts[self::CMS_PAGE]) === 1,
        ];
        $refused = array_search(false, $holds, true);

        return $refused === false ? null : $refused;
    }

    /**
     * The visit an address names
     *
     * @param SignedPreviewInterface $signed One whose facts were checked
     * @return PreviewVisitInterface|null Null for the plainest visit
     */
    private function visitOf(SignedPreviewInterface $signed): ?PreviewVisitInterface
    {
        $visit = $signed->getVisit();
        if ($visit === null) {
            return null;
        }
        $facts = $signed->getFacts();

        return $this->visits->create(
            $visit->getCustomerGroupId(),
            $visit->getDay(),
            $facts[self::PAGE] ?? '',
            isset($facts[self::CATEGORY]) ? (int)$facts[self::CATEGORY] : null,
            $facts[self::CMS_PAGE] ?? null
        );
    }
}
