<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Magento\Store\Model\ScopeInterface;

class OutlineAccess
{
    /**
     * @param ScopeConfigInterface $config
     * @param RemoteAddress $remote
     */
    public function __construct(
        private readonly ScopeConfigInterface $config,
        private readonly RemoteAddress $remote
    ) {
    }

    /**
     * The shared page may link the stylesheet independently of the visitor.
     *
     * @param int $storeId
     * @return bool
     */
    public function enabled(int $storeId): bool
    {
        return $this->config->isSetFlag(
            'hryvinskyi_mega_menu/developer/outline',
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Only an explicit IP match allows the private response, including when the list is empty.
     *
     * @param int $storeId
     * @return bool
     */
    public function allowed(int $storeId): bool
    {
        if (!$this->enabled($storeId)) {
            return false;
        }
        $list = $this->config->getValue('dev/restrict/allow_ips', ScopeInterface::SCOPE_STORE, $storeId);
        $ip = $this->remote->getRemoteAddress();
        if (!is_string($list) || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return false;
        }

        return in_array($ip, array_map('trim', explode(',', $list)), true);
    }
}
