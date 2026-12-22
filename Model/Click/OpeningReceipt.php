<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\OpeningRecorderInterface;

/** Takes the openings of the bar's submenus that one page view collected. */
class OpeningReceipt implements ReceiptInterface
{
    /**
     * @param CountedPage $page
     * @param OpeningRecorderInterface $recorder
     */
    public function __construct(
        private readonly CountedPage $page,
        private readonly OpeningRecorderInterface $recorder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function limit(): int
    {
        return 4096;
    }

    /**
     * @inheritDoc
     */
    public function receive(int $storeId, array $data): bool
    {
        $phone = $data['phone'] ?? null;
        $openings = $this->openings($data['openings'] ?? null);
        if (count($data) !== 6 || !is_bool($phone) || $openings === [] || !is_string($data['panel'] ?? null)) {
            return false;
        }
        $head = $this->page->menu($storeId, $data)?->getHead();

        return $head !== null
            && $this->recorder->record($head->getMenuId(), $storeId, $head->getRevision(), $openings, $phone);
    }

    /**
     * Read how often each bar entry was opened and followed.
     *
     * @param mixed $sent
     * @return array<int|string,array{opens:int,followed:int}> Empty when any of it is not what the storefront sends
     */
    private function openings(mixed $sent): array
    {
        $openings = [];
        foreach (is_array($sent) ? $sent : [] as $key => $numbers) {
            if (!preg_match('/^[A-Za-z0-9_:@-]{1,96}$/D', (string)$key) || !is_array($numbers)
                || array_keys($numbers) !== [0, 1] || !is_int($numbers[0]) || !is_int($numbers[1])
            ) {
                return [];
            }
            $openings[$key] = ['opens' => $numbers[0], 'followed' => $numbers[1]];
        }

        return $openings;
    }
}
