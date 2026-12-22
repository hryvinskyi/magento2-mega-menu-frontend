<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Click;

/** Reads what a page posts and hands it to the receipt of its kind. */
class Inbox
{
    /**
     * @param array<string,ReceiptInterface> $receipts By the field only a message of that kind carries
     */
    public function __construct(private readonly array $receipts)
    {
    }

    /**
     * Accept only the small JSON payloads sent by the storefront.
     *
     * @param int $storeId
     * @param bool $xhr
     * @param string $type
     * @param string $body
     * @return bool Whether something was counted
     */
    public function take(int $storeId, bool $xhr, string $type, string $body): bool
    {
        $size = strlen($body);
        $fits = array_filter(
            $this->receipts,
            static fn (ReceiptInterface $receipt): bool => $size <= $receipt->limit()
        );
        if (!$xhr || $type !== 'application/json' || $fits === []) {
            return false;
        }
        $data = json_decode($body, true, 4);
        if (!is_array($data)) {
            return false;
        }
        foreach ($fits as $field => $receipt) {
            if (array_key_exists($field, $data)) {
                return $receipt->receive($storeId, $data);
            }
        }

        return false;
    }
}
