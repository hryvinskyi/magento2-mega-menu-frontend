<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\ViewModel\Block;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuFrontend\Api\BlockViewInterface;
use Magento\Cms\Api\GetBlockByIdentifierInterface;
use Magento\Cms\Model\Template\Filter;
use Magento\Cms\Model\Template\FilterProvider;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * A CMS block's content as the shop renders it: loaded by its identifier for the store view and passed through the
 * platform's CMS block filter, which resolves its directives and widgets
 *
 * A block that is switched off, or no longer exists in the store view, prints nothing.
 *
 * What the content prints is whatever its directives and widgets print, which may be a product's price or anything
 * else the visitor's customer group and currency decide; the menu's cached copy is therefore kept per visitor.
 */
class CmsRenderer extends TemplateBlockRenderer
{
    private const IDENTIFIER = 'identifier';

    /**
     * @param GetBlockByIdentifierInterface $blocks
     * @param FilterProvider $filters
     * @param string $kind
     * @param string $template
     */
    public function __construct(
        private readonly GetBlockByIdentifierInterface $blocks,
        private readonly FilterProvider $filters,
        string $kind,
        string $template
    ) {
        parent::__construct($kind, $template);
    }

    /**
     * @inheritDoc
     */
    public function variesByCustomer(): bool
    {
        return true;
    }

    /**
     * Get the CMS block's content, rendered
     *
     * @param WrittenBlockInterface $part
     * @param BlockViewInterface $view
     * @return string HTML; '' when the block is switched off or missing
     */
    public function getContent(WrittenBlockInterface $part, BlockViewInterface $view): string
    {
        $identifier = $part->getValues()[self::IDENTIFIER] ?? '';
        if (!is_string($identifier) || $identifier === '') {
            return '';
        }
        $storeId = $view->getStoreId();
        try {
            $block = $this->blocks->execute($identifier, $storeId);
        } catch (NoSuchEntityException) {
            return '';
        }
        if ($block->isActive() !== true) {
            return '';
        }
        $filter = $this->filters->getBlockFilter();
        if ($filter instanceof Filter) {
            $filter->setStoreId($storeId);
        }

        return (string)$filter->filter((string)$block->getContent());
    }
}
