<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Config\Source;

use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * The menus a widget can print, offered by name and kept by identifier, which a rename leaves as it is
 */
class MenuOptions implements OptionSourceInterface
{
    /**
     * @param MenuRepositoryInterface $menus
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus
    ) {
    }

    /**
     * Get the menus as options
     *
     * @return list<array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $options = [];
        foreach ($this->menus->getList() as $menu) {
            $options[] = ['value' => $menu->getCode(), 'label' => $menu->getName()];
        }

        return $options;
    }
}
