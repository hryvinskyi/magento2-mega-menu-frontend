<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;

/**
 * The address a page asks a menu's submenus from, written by the page and read back by the answer
 *
 * It names the menu by its identifier and, for a print placed by hand, the name its element ids carry, so that the
 * answer fills the panels that print holds. For a menu whose display rules ask about the page, it also names the
 * page being viewed: its type, the category and the CMS page; the answer is then the one for that page, while one
 * cached answer serves every page of a menu without such rules. Nothing else is written, and nothing else is read.
 *
 * The page signs those facts with the secret of the installation, and an address whose signature does not hold
 * names nothing at all: no menu, no print and no page. Only an address a page of this installation wrote is
 * therefore answered, and every other one is answered as a menu that does not exist, before any menu is looked
 * for — so nobody can have a render of their own, and a copy of it in the caches, for each of an endless number of
 * addresses. What a signed address holds is read strictly besides: a menu, a print or a page in a form no page
 * writes is never taken for one.
 */
class SubmenusAddress
{
    private const ROUTE = 'mega_menu/submenus/index';
    private const MENU = 'menu';
    private const PRINT = 'print';
    private const PAGE_TYPE = 'type';
    private const CATEGORY = 'category';
    private const CMS_PAGE = 'cms';
    private const SIGNATURE = 'sig';

    /**
     * The facts the signature covers, in the order it covers them
     */
    private const FACTS = [self::MENU, self::PRINT, self::PAGE_TYPE, self::CATEGORY, self::CMS_PAGE];

    /**
     * What separates one fact from the next in the text that is signed, and a fact's name from its value
     *
     * Neither can stand in a fact a page writes, and the text holds every fact under its own name, so one text
     * belongs to one set of facts: a signature cannot be read as covering a value moved to another field.
     */
    private const BETWEEN_FACTS = "\n";
    private const AFTER_NAME = '=';

    /**
     * A menu's identifier: lower-case letters and digits in runs joined by single dashes
     */
    private const MENU_CODE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
    private const MENU_CODE_LENGTH = 64;

    /**
     * The name of a print placed by hand, as its element ids carry it
     */
    private const PRINT_NAME = '/^[A-Za-z0-9_-]{1,128}$/';

    /**
     * A category's id: a positive whole number
     */
    private const CATEGORY_ID = '/^[1-9][0-9]{0,9}$/';

    /**
     * A CMS page's identifier, as the platform accepts one when a page is saved
     */
    private const CMS_PAGE_IDENTIFIER = '/^[a-z0-9][a-z0-9_\/-]+(\.[a-z0-9_-]+)?$/';
    private const CMS_PAGE_LENGTH = 100;

    /**
     * @param UrlInterface $urls
     * @param PageTypesInterface $pageTypes
     * @param EncryptorInterface $encryptor Signs and checks with the installation's encryption key
     */
    public function __construct(
        private readonly UrlInterface $urls,
        private readonly PageTypesInterface $pageTypes,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * Get the address of a menu's submenus, signed
     *
     * @param string $menuCode
     * @param string $printName The name the print's element ids carry; '' for the header's print
     * @param string $pageType The page type's code; '' for none
     * @param int|null $categoryId The category whose page is viewed; null for none
     * @param string|null $cmsPage The identifier of the CMS page viewed; null for none
     * @return string
     */
    public function urlOf(
        string $menuCode,
        string $printName,
        string $pageType,
        ?int $categoryId,
        ?string $cmsPage
    ): string {
        $facts = [
            self::MENU => $menuCode,
            self::PRINT => $printName,
            self::PAGE_TYPE => $pageType,
            self::CATEGORY => $categoryId === null ? '' : (string)$categoryId,
            self::CMS_PAGE => $cmsPage ?? '',
        ];
        $query = array_filter($facts, static fn (string $value): bool => $value !== '');
        $query[self::SIGNATURE] = $this->signatureOf($facts);

        return $this->urls->getUrl(self::ROUTE, ['_query' => $query, '_nosid' => true]);
    }

    /**
     * Get the identifier of the menu an address names
     *
     * @param RequestInterface $request
     * @return string|null Null when it names none, and for an address this installation did not sign
     */
    public function codeOf(RequestInterface $request): ?string
    {
        if (!$this->isSigned($request)) {
            return null;
        }
        $code = $request->getParam(self::MENU);

        return is_string($code) && strlen($code) <= self::MENU_CODE_LENGTH && preg_match(self::MENU_CODE, $code) === 1
            ? $code
            : null;
    }

    /**
     * Get the name the element ids of the print an address names carry
     *
     * @param RequestInterface $request
     * @return string '' for the header's print, for a name no print carries, and for an address this installation
     *         did not sign
     */
    public function printNameOf(RequestInterface $request): string
    {
        if (!$this->isSigned($request)) {
            return '';
        }
        $name = $request->getParam(self::PRINT);

        return is_string($name) && preg_match(self::PRINT_NAME, $name) === 1 ? $name : '';
    }

    /**
     * Get the page an address names
     *
     * @param RequestInterface $request
     * @return array{string, int|null, string|null}|null The page type's code ('' for none), the category and the
     *         CMS page's identifier; null when a fact is given in a form no page writes, and for an address this
     *         installation did not sign
     */
    public function pageOf(RequestInterface $request): ?array
    {
        if (!$this->isSigned($request)) {
            return null;
        }
        $pageType = $request->getParam(self::PAGE_TYPE);
        $category = $request->getParam(self::CATEGORY);
        $cmsPage = $request->getParam(self::CMS_PAGE);
        if (!$this->isPageType($pageType) || !$this->isCategoryId($category) || !$this->isCmsPage($cmsPage)) {
            return null;
        }

        return [$pageType ?? '', $category === null ? null : (int)$category, $cmsPage];
    }

    /**
     * Whether the facts of an address carry the signature this installation gives them
     *
     * It is the first thing every reader asks, so that an address nobody's page wrote costs a hash and nothing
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
     * Whether a value is absent or the code of a page type the rules know
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true string|null $value
     */
    private function isPageType(mixed $value): bool
    {
        return $value === null || (is_string($value) && array_key_exists($value, $this->pageTypes->all()));
    }

    /**
     * Whether a value is absent or a category's id
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true string|null $value
     */
    private function isCategoryId(mixed $value): bool
    {
        return $value === null || (is_string($value) && preg_match(self::CATEGORY_ID, $value) === 1);
    }

    /**
     * Whether a value is absent or a CMS page's identifier
     *
     * @param mixed $value
     * @return bool
     * @phpstan-assert-if-true string|null $value
     */
    private function isCmsPage(mixed $value): bool
    {
        return $value === null
            || (is_string($value)
                && strlen($value) <= self::CMS_PAGE_LENGTH
                && preg_match(self::CMS_PAGE_IDENTIFIER, $value) === 1);
    }
}
