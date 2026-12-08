<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\PreviewAddressInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\UrlInterface;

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
 */
class PreviewAddress implements PreviewAddressInterface
{
    private const ROUTE = 'mega_menu/preview/index';
    private const MENU = 'menu';
    private const STORE = 'store';
    private const ORIGIN = 'origin';
    private const UNTIL = 'until';
    private const SIGNATURE = 'sig';

    /**
     * The facts the signature covers, in the order it covers them
     */
    private const FACTS = [self::MENU, self::STORE, self::ORIGIN, self::UNTIL];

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
     * @param int $lifetime How long an address is answered for, in seconds
     */
    public function __construct(
        private readonly UrlInterface $urls,
        private readonly EncryptorInterface $encryptor,
        private readonly UtcClockInterface $clock,
        private readonly int $lifetime = 43200
    ) {
    }

    /**
     * @inheritDoc
     */
    public function urlOf(int $menuId, int $storeId, string $editorOrigin): string
    {
        $facts = [
            self::MENU => (string)$menuId,
            self::STORE => (string)$storeId,
            self::ORIGIN => $editorOrigin,
            self::UNTIL => (string)($this->clock->now()->getTimestamp() + $this->lifetime),
        ];
        $query = $facts + [self::SIGNATURE => $this->signatureOf($facts)];

        return $this->urls->getUrl(self::ROUTE, [
            '_query' => $query,
            '_nosid' => true,
            '_scope' => $storeId,
            '_scope_to_url' => true,
        ]);
    }

    /**
     * Get the menu an address names and the origin it answers to
     *
     * @param RequestInterface $request
     * @param int $storeId The store view the request resolved to
     * @return array{int, string}|null The menu and the origin of the document that shows the render; null for an
     *         address this installation did not sign, one whose life is over, one written for another store view,
     *         and one holding a fact in a form no screen writes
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

        return [(int)$menu, $origin];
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
