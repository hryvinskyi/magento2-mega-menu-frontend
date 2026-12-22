<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Suggestion\SearchRecorderInterface;

/** Takes one search and the path of the page it began on. */
class SearchReceipt implements ReceiptInterface
{
    /**
     * @param ClickPolicy $policy
     * @param SearchRecorderInterface $recorder
     */
    public function __construct(
        private readonly ClickPolicy $policy,
        private readonly SearchRecorderInterface $recorder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function limit(): int
    {
        return 2048;
    }

    /**
     * @inheritDoc
     */
    public function receive(int $storeId, array $data): bool
    {
        $search = $data['search'] ?? null;
        $from = $data['from'] ?? null;

        return count($data) === 3 && ($data['store'] ?? null) === $storeId && is_string($search) && is_string($from)
            && ($from === '' || str_starts_with($from, '/'))
            && $this->policy->allows($storeId)
            && $this->recorder->record($storeId, $search, $from);
    }
}
