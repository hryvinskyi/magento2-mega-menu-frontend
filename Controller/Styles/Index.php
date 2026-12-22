<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Styles;

use Hryvinskyi\MegaMenuFrontend\Model\Render\StylesAnswer;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers a page with the own stylesheet of a menu, which the page cache keeps like a page
 *
 * The answer is the layout of this action and nothing around it, as a stylesheet; its block reports the
 * stylesheet's cache tag as a page's blocks do, so the page cache keeps it until the menu's own styles change. An
 * address that names no menu written for the store view, a store view with the module off, and a menu with nothing
 * of its own to style are not found, and asking for them writes and purges nothing. Search engines are told not to
 * index it: it is part of every page, not a page of its own.
 */
class Index implements HttpGetActionInterface
{
    private const NOT_FOUND = 404;
    private const ROBOTS = 'X-Robots-Tag';
    private const NOT_INDEXED = 'noindex';
    private const CONTENT_TYPE = 'Content-Type';
    private const STYLESHEET = 'text/css; charset=utf-8';

    /**
     * @param ResultFactory $results
     * @param StylesAnswer $answer
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly StylesAnswer $answer
    ) {
    }

    /**
     * Answer with the stylesheet, or as not found
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->answer->isAnswered()) {
            return $this->notIndexed($this->results->create(ResultFactory::TYPE_RAW))
                ->setHttpResponseCode(self::NOT_FOUND);
        }

        return $this->notIndexed($this->results->create(ResultFactory::TYPE_LAYOUT))
            ->setHeader(self::CONTENT_TYPE, self::STYLESHEET, true);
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
