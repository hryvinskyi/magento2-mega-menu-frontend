<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Block;

use Hryvinskyi\MegaMenuFrontend\Model\Render\MenuState;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenusAnswer;
use Hryvinskyi\MegaMenuFrontend\ViewModel\MenuEntries;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Prints the submenus the request's address asks for, each inside an element that names the panel it fills
 *
 * It holds no rule: it asks the printing of the answer, which uses the partials the page uses, so the two ways of
 * loading submenus print the same markup. Nothing is marked as the current page: one cached answer serves many
 * pages, and the page's script marks the link once it has moved the submenus in.
 */
class Submenus extends Template implements IdentityInterface
{
    /**
     * A part of the cache key that keeps the answer apart from a print of the menu
     */
    private const CACHE_KEY = 'submenus';

    /**
     * @var string
     */
    protected $_template = 'Hryvinskyi_MegaMenuFrontend::submenus.phtml';

    /**
     * @var MenuState|null
     */
    private ?MenuState $state = null;

    /**
     * @var bool
     */
    private bool $stateFound = false;

    /**
     * @param Context $context
     * @param SubmenusAnswer $answer
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly SubmenusAnswer $answer,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Get what each entry's panel is printed from
     *
     * @return MenuEntries|null Null when nothing is printed
     */
    public function getEntries(): ?MenuEntries
    {
        return $this->state()?->views()?->entries();
    }

    /**
     * Get the cache tags of what the block prints
     *
     * @return list<string>
     */
    public function getIdentities(): array
    {
        return $this->state()?->tags() ?? [];
    }

    /**
     * Get the parts of the key the printed submenus are cached under
     *
     * @return array<int|string, mixed>
     */
    public function getCacheKeyInfo(): array
    {
        return [...parent::getCacheKeyInfo(), self::CACHE_KEY, ...($this->state()?->cacheKey() ?? [])];
    }

    /**
     * Get how long the printed submenus are cached
     *
     * @return int|null
     */
    protected function getCacheLifetime(): ?int
    {
        return $this->state()?->cacheLifetime();
    }

    /**
     * Print the submenus, or nothing when there are none to print
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->getEntries() === null ? '' : (string)parent::_toHtml();
    }

    /**
     * The printing of the submenus, found on first use
     *
     * @return MenuState|null
     */
    private function state(): ?MenuState
    {
        if (!$this->stateFound) {
            $this->stateFound = true;
            $this->state = $this->answer->state();
        }

        return $this->state;
    }
}
