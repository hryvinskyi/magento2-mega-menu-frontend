<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Preview;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAnswer;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewedPageInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Renders the draft of a menu as the store view of the signed address would show it
 *
 * The signature of the address is the whole permission: there is no admin session here and no role to ask. It is
 * checked before anything at all is read, and an address this installation did not write, or one whose life is
 * over, is not found — with no message and no hint which of its facts was wrong, so that nothing about them can be
 * learnt by asking.
 *
 * What is answered is a whole page of the storefront, with the draft in the place that page's header keeps for a
 * menu: a menu is read against the page it stands in. Which page is drawn around it is not this route's question —
 * it is asked of the page the draft is shown in, and answered there. No copy of the answer is kept, by this shop or
 * by anything in front of it: a draft changes while a person edits it, so a copy from a moment ago would be read as
 * the draft. Search engines are told not to index it and the shop is not told which page the person came from: the
 * address of the render is the only permission it has, and a referrer would hand it to whoever is linked next.
 */
class Index implements HttpGetActionInterface
{
    private const NOT_FOUND = 404;
    private const ROBOTS = 'X-Robots-Tag';
    private const NOT_INDEXED = 'noindex';
    private const REFERRER = 'Referrer-Policy';
    private const NO_REFERRER = 'no-referrer';
    private const CACHING = 'Cache-Control';
    private const KEPT_BY_NOBODY = 'no-store, no-cache, must-revalidate';
    private const OLD_CACHING = 'Pragma';
    private const OLD_KEPT_BY_NOBODY = 'no-cache';

    /**
     * @param ResultFactory $results
     * @param PreviewAnswer $answer
     * @param PreviewedPageInterface $page
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly PreviewAnswer $answer,
        private readonly PreviewedPageInterface $page
    ) {
    }

    /**
     * Answer with the render of the draft, or as not found
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->answer->isAddressed()) {
            return $this->ofTheEditorAlone($this->results->create(ResultFactory::TYPE_RAW))
                ->setHttpResponseCode(self::NOT_FOUND);
        }

        return $this->ofTheEditorAlone($this->page->pageOf($this));
    }

    /**
     * Tell everything between the shop and the screen that the answer is that screen's alone
     *
     * @param ResultInterface $result
     * @return ResultInterface
     */
    private function ofTheEditorAlone(ResultInterface $result): ResultInterface
    {
        return $result
            ->setHeader(self::ROBOTS, self::NOT_INDEXED, true)
            ->setHeader(self::REFERRER, self::NO_REFERRER, true)
            ->setHeader(self::CACHING, self::KEPT_BY_NOBODY, true)
            ->setHeader(self::OLD_CACHING, self::OLD_KEPT_BY_NOBODY, true);
    }
}
