<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Click;

/**
 * Counts one kind of message a page sends about the use of its menu.
 */
interface ReceiptInterface
{
    /**
     * Get the most bytes a message of this kind may have.
     *
     * @return int
     */
    public function limit(): int;

    /**
     * Count a message for the store that received it, if everything in it holds.
     *
     * @param int $storeId
     * @param array<mixed> $data
     * @return bool Whether something was counted
     */
    public function receive(int $storeId, array $data): bool;
}
