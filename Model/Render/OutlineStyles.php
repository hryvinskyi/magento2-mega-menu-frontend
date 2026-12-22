<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\OwnStyles\CssRules;
use Magento\Framework\Escaper;

class OutlineStyles
{
    /**
     * @param OutlineAccess $access
     * @param MenuSwitchInterface $menus
     * @param WrittenMenuProviderInterface $provider
     * @param CssRules $css
     * @param Escaper $escaper
     */
    public function __construct(
        private readonly OutlineAccess $access,
        private readonly MenuSwitchInterface $menus,
        private readonly WrittenMenuProviderInterface $provider,
        private readonly CssRules $css,
        private readonly Escaper $escaper
    ) {
    }

    /**
     * Match only parts actually printed, including panels that arrive after the bar.
     *
     * @param int $storeId
     * @param mixed $code
     * @return string
     */
    public function of(int $storeId, mixed $code): string
    {
        if (!$this->access->allowed($storeId) || !$this->menus->isEnabled($storeId)
            || !is_string($code) || strlen($code) > 64 || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $code)
        ) {
            return '';
        }
        $head = $this->provider->writtenHeadOfCode($code, $storeId);
        if ($head === null) {
            return '';
        }

        $parts = $this->css->menu($code) . ' [data-mm-part]';
        $sheet = $this->css->important($parts, ['outline:1px dashed #8041de', 'outline-offset:-1px']);
        $sheet .= $this->css->important($parts . '::before', [
            'content:attr(data-mm-part)', 'display:block', 'background:#372060', 'color:#fff',
            'font:12px/1.4 monospace', 'padding:2px 4px', 'overflow-wrap:anywhere', 'pointer-events:none',
            'white-space:normal', 'text-transform:none',
        ]);
        foreach ($head->getRules() as $part => $rule) {
            $sheet .= $this->css->important($this->css->part($code, (string)$part) . '::before', [
                'content:attr(data-mm-part) " · ' . $this->escaper->escapeCss($rule) . '"',
            ]);
        }

        return $sheet;
    }
}
