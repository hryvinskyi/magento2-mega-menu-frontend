<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Preview;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewFragment;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewHeaders;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Answers the menu alone for the draft on an editor's screen, which the script of a render swaps in
 *
 * The signature of the address is the whole permission, as it is for the render's page, and is checked before
 * anything is read: an address this installation did not write, or one whose life is over, is not found, with no body.
 * An address that names no draft still kept is gone, with no body, so the script loads the page again. Otherwise the
 * answer is JSON: the markup of the menu's `nav` and of its bottom bar, its own styles as text, and the parts the visit
 * is not shown.
 */
class Fragment implements HttpGetActionInterface
{
    private const NOT_FOUND = 404;
    private const GONE = 410;

    /**
     * @param ResultFactory $results
     * @param PreviewFragment $fragment
     * @param PreviewHeaders $headers
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly PreviewFragment $fragment,
        private readonly PreviewHeaders $headers
    ) {
    }

    /**
     * Answer with the menu alone, as not found, or as gone
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        if (!$this->fragment->isAddressed()) {
            return $this->headers->ofTheEditorAlone($this->nothing(self::NOT_FOUND));
        }
        $answer = $this->fragment->answer();
        if ($answer === null) {
            return $this->headers->ofTheEditorAlone($this->nothing(self::GONE));
        }
        $json = $this->results->create(ResultFactory::TYPE_JSON);
        if (!$json instanceof Json) {
            throw new \LogicException('The result factory answers no JSON result.');
        }

        return $this->headers->ofTheEditorAlone($json->setData($answer));
    }

    /**
     * An answer with a status and no body
     *
     * @param int $status
     * @return ResultInterface
     */
    private function nothing(int $status): ResultInterface
    {
        $raw = $this->results->create(ResultFactory::TYPE_RAW);
        if ($raw instanceof Raw) {
            $raw->setContents('');
        }

        return $raw->setHttpResponseCode($status);
    }
}
