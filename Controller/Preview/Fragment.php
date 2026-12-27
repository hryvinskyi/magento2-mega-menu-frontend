<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Preview;

use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewFragment;
use Hryvinskyi\StorefrontPreview\Api\PreviewAccessInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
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
    /**
     * @param ResultFactory $results
     * @param PreviewFragment $fragment
     * @param PreviewAccessInterface $access
     */
    public function __construct(
        private readonly ResultFactory $results,
        private readonly PreviewFragment $fragment,
        private readonly PreviewAccessInterface $access
    ) {
    }

    /**
     * Answer with the menu alone, as not found, or as gone
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        return $this->access->answer(
            $this->fragment->isAddressed() ? $this->fragment : null,
            fn (PreviewFragment $fragment): ?ResultInterface => $this->drawn($fragment)
        );
    }

    /**
     * The menu alone, as JSON
     *
     * @param PreviewFragment $fragment
     * @return ResultInterface|null Null when the address names no draft still kept
     */
    private function drawn(PreviewFragment $fragment): ?ResultInterface
    {
        $answer = $fragment->answer();
        if ($answer === null) {
            return null;
        }
        $json = $this->results->create(ResultFactory::TYPE_JSON);
        if (!$json instanceof Json) {
            throw new \LogicException('The result factory answers no JSON result.');
        }

        return $json->setData($answer);
    }
}
