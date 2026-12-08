<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuFrontend\Api\MenuPrintInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuState;
use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuStateFactory;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuEntries;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuNav;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;
use Magento\Widget\Block\BlockInterface;

/**
 * Prints a menu: the header's, or the one whose identifier the data `menu_code` names (a layout block's argument
 * or a widget's parameter)
 *
 * It holds no rule: each instance asks one state of its own. A widget is printed only by a block of the widget
 * interface, which is why this block declares it.
 *
 * @api
 */
class Menu extends Template implements MenuPrintInterface, IdentityInterface, BlockInterface
{
    private const MENU_CODE = 'menu_code';

    /**
     * @var string
     */
    protected $_template = 'Hryvinskyi_MegaMenuFrontend::menu.phtml';

    /**
     * @var MenuState|null
     */
    private ?MenuState $state = null;

    /**
     * @param Context $context
     * @param MenuStateFactory $states
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly MenuStateFactory $states,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get the menu as the visit is shown it
     *
     * @return WrittenMenuInterface|null Null when nothing is printed
     */
    public function getMenu(): ?WrittenMenuInterface
    {
        return $this->state()->menu();
    }

    /**
     * Get what the menu's `nav` is printed from
     *
     * @return MenuNav|null Null when nothing is printed
     */
    public function getNav(): ?MenuNav
    {
        return $this->state()->views()?->nav();
    }

    /**
     * Get what each entry of the bar is printed from
     *
     * @return MenuEntries|null Null when nothing is printed
     */
    public function getEntries(): ?MenuEntries
    {
        return $this->state()->views()?->entries();
    }

    /**
     * Get the cache tags of what the block prints
     *
     * @return list<string>
     */
    public function getIdentities(): array
    {
        return $this->state()->tags();
    }

    /**
     * Get the block's lifetime as a fragment of its own under a page cache that includes fragments
     *
     * The page cache reads it from the block object.
     *
     * @return int|null
     */
    public function getTtl(): ?int
    {
        return $this->state()->fragmentLifetime();
    }

    /**
     * Get the parts of the key the printed menu is cached under
     *
     * @return array<int|string, mixed>
     */
    public function getCacheKeyInfo(): array
    {
        return [...parent::getCacheKeyInfo(), ...$this->state()->cacheKey()];
    }

    /**
     * Get how long the printed menu is cached
     *
     * @return int|null
     */
    protected function getCacheLifetime(): ?int
    {
        return $this->state()->cacheLifetime();
    }

    /**
     * Print the menu, or nothing when there is none to print
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->getMenu() === null ? '' : (string)parent::_toHtml();
    }

    /**
     * Mark the link to the page being viewed, in a copy taken from the cache as in a fresh one
     *
     * @param string $html
     * @return string
     */
    protected function _afterToHtml($html): string
    {
        return $this->state()->marked((string)$html);
    }

    /**
     * The state of this block's printing, created on first use
     *
     * @return MenuState
     */
    private function state(): MenuState
    {
        if ($this->state === null) {
            $code = $this->getData(self::MENU_CODE);
            $this->state = $this->states->create([
                'menuCode' => is_string($code) ? $code : '',
                'blockName' => (string)$this->getNameInLayout(),
            ]);
        }

        return $this->state;
    }
}
