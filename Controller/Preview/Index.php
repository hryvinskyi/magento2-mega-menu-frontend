<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Preview;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewAnswer;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewHeaders;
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
 * What is answered is the store view's own header with the draft in the place that header keeps for a menu, and
 * nothing below it: a menu is read against the header it drops out of, and the content, the footer and the cart of a
 * visitor's page only cost the render its time. The page is this route's own layout handle, so no page layout is
 * added to the list a shop picks a page's layout from.
 */
class Index implements HttpGetActionInterface
{
    private const NOT_FOUND = 404;

    /**
     * @param ResultFactory $results
     * @param PreviewAnswer $answer
     * @param PreviewHeaders $headers
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly PreviewAnswer $answer,
        private readonly PreviewHeaders $headers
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
            return $this->headers->ofTheEditorAlone($this->results->create(ResultFactory::TYPE_RAW))
                ->setHttpResponseCode(self::NOT_FOUND);
        }

        return $this->headers->ofTheEditorAlone($this->results->create(ResultFactory::TYPE_PAGE));
    }
}
