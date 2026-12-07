<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Submenus;

use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenusAnswer;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers a page's script with the submenus of a menu, as a fragment the page cache keeps like a page
 *
 * The answer is the layout of this action and nothing around it; its block reports its cache tags as a page's
 * blocks do, so the page cache tags and varies it as it does a page. An address that names no menu written for the
 * store view, or a store view with the module off, is not found, and asking for it writes and purges nothing.
 * Search engines are told not to index it: it is part of every page, not a page of its own.
 */
class Index implements HttpGetActionInterface
{
    private const NOT_FOUND = 404;
    private const ROBOTS = 'X-Robots-Tag';
    private const NOT_INDEXED = 'noindex';

    /**
     * @param ResultFactory $results
     * @param SubmenusAnswer $answer
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly SubmenusAnswer $answer
    ) {
    }

    /**
     * Answer with the submenus, or as not found
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->answer->isAnswered()) {
            return $this->notIndexed($this->results->create(ResultFactory::TYPE_RAW))
                ->setHttpResponseCode(self::NOT_FOUND);
        }

        return $this->notIndexed($this->results->create(ResultFactory::TYPE_LAYOUT));
    }

    /**
     * Tell search engines not to index an answer
     *
     * @param ResultInterface $result
     * @return ResultInterface
     */
    private function notIndexed(ResultInterface $result): ResultInterface
    {
        return $result->setHeader(self::ROBOTS, self::NOT_INDEXED, true);
    }
}
