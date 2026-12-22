<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;

/**
 * The address a page links a menu's own stylesheet from, written by the page and read back by the answer
 *
 * It names the menu by its identifier and the stylesheet by a hash of its content: the store view is the request's,
 * and the stylesheet is the same for every visitor and every page, so one address serves them all until the menu's own
 * styles change. A browser may therefore keep what it got under an address for good; styles that changed are linked
 * under another one. The answer reads the menu alone, so an address of before is still answered, with the styles as
 * they are now, for as long as a page kept somewhere names it.
 *
 * The page signs the identifier and the hash with the secret of the installation, under the name of the stylesheet's
 * route, so a signature written for another address of the menu is no signature here. An address whose signature does
 * not hold names no menu, before any menu is looked for, so nobody can have a stylesheet of their own, and a copy of
 * it in the caches, for each of an endless number of addresses. A signed identifier in a form no menu has names no
 * menu either.
 */
class StylesAddress
{
    /**
     * The parameter that carries the hash of the content linked
     */
    public const VERSION = 'v';

    /**
     * How the content is hashed
     */
    public const CONTENT_HASH = 'sha1';

    private const ROUTE = 'mega_menu/styles/index';
    private const MENU = 'menu';
    private const SIGNATURE = 'sig';

    /**
     * A menu's identifier: lower-case letters and digits in runs joined by single dashes
     */
    private const MENU_CODE = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';
    private const MENU_CODE_LENGTH = 64;

    /**
     * @param UrlInterface $urls
     * @param EncryptorInterface $encryptor Signs and checks with the installation's encryption key
     */
    public function __construct(
        private readonly UrlInterface $urls,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    /**
     * Get the address of a menu's own stylesheet, signed
     *
     * @param string $menuCode
     * @param string $version The hash of the stylesheet's content
     * @return string
     */
    public function urlOf(string $menuCode, string $version): string
    {
        return $this->urls->getUrl(self::ROUTE, [
            '_query' => [
                self::MENU => $menuCode,
                self::VERSION => $version,
                self::SIGNATURE => $this->signatureOf($menuCode, $version),
            ],
            '_nosid' => true,
        ]);
    }

    /**
     * Get the identifier of the menu an address names
     *
     * The signature is checked first and in constant time, so an address nobody's page wrote costs a hash and
     * nothing else, and tells nothing about how much of a wrong signature is right.
     *
     * @param RequestInterface $request
     * @return string|null Null when it names none, and for an address this installation did not sign
     */
    public function codeOf(RequestInterface $request): ?string
    {
        $code = $request->getParam(self::MENU);
        $version = $request->getParam(self::VERSION);
        $given = $request->getParam(self::SIGNATURE);
        if (!is_string($code) || !is_string($version) || !is_string($given)
            || !hash_equals($this->signatureOf($code, $version), $given)
        ) {
            return null;
        }

        return strlen($code) <= self::MENU_CODE_LENGTH && preg_match(self::MENU_CODE, $code) === 1 ? $code : null;
    }

    /**
     * The signature of a menu's identifier and of a stylesheet's hash, as the address of the stylesheet carries it
     *
     * @param string $menuCode
     * @param string $version
     * @return string
     */
    private function signatureOf(string $menuCode, string $version): string
    {
        return $this->encryptor->hash(
            self::ROUTE . "\n" . self::MENU . '=' . $menuCode . "\n" . self::VERSION . '=' . $version
        );
    }
}
