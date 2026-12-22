<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickRecorderInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickVersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/** Takes the click on one link of the menu. */
class ClickReceipt implements ReceiptInterface
{
    /**
     * @param CountedPage $page
     * @param ClickPolicy $policy
     * @param ClickRecorderInterface $recorder
     * @param ClickLinksInterface $links
     * @param ClickVersionInterface $versions
     */
    public function __construct(
        private readonly CountedPage $page,
        private readonly ClickPolicy $policy,
        private readonly ClickRecorderInterface $recorder,
        private readonly ClickLinksInterface $links,
        private readonly ClickVersionInterface $versions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function limit(): int
    {
        return 1024;
    }

    /**
     * @inheritDoc
     */
    public function receive(int $storeId, array $data): bool
    {
        $top = $data['top'] ?? null;
        $link = $data['link'] ?? null;
        $phone = $data['phone'] ?? null;
        if (count($data) !== 7 || !is_bool($phone) || !is_string($top) || !is_string($link)
            || !preg_match('/^[A-Za-z0-9_:@-]{1,96}$/D', $top)
            || !preg_match('/^[A-Za-z0-9_:@-]{1,96}$/D', $link)
            || (($data['panel'] ?? null) === null && $top !== $link)
        ) {
            return false;
        }
        $menu = $this->page->menu($storeId, $data);
        $head = $menu?->getHead();
        if ($menu === null || $head === null
            || !$this->recorder->record($head->getMenuId(), $storeId, $head->getRevision(), $top, $link, $phone)
        ) {
            return false;
        }
        if ($this->policy->shares($storeId)) {
            $this->share($menu, $top, $link);
        }

        return true;
    }

    /**
     * Report the counted click with the names and the version of its destination.
     *
     * @param WrittenMenuInterface $menu
     * @param string $top
     * @param string $link
     * @return void
     */
    private function share(WrittenMenuInterface $menu, string $top, string $link): void
    {
        $head = $menu->getHead();
        $version = $this->versions->current($head->getMenuId(), $head->getStoreId(), $head->getRevision());
        if ($version === null) {
            return;
        }
        foreach ($this->links->of($menu) as $destination) {
            if ($destination['top'] === $top && $destination['link'] === $link) {
                $place = $destination['barTitle'];
                if ($destination['where'] !== '') {
                    $place .= ' / ' . $destination['where'];
                }
                $this->policy->publish($head->getStoreId(), $destination['title'], $place, $version);

                return;
            }
        }
    }
}
