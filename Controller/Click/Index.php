<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Click;

use Hryvinskyi\MegaMenuFrontend\Model\Click\Inbox;
use Hryvinskyi\MegaMenuFrontend\Model\Render\RenderedRequest;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/** An empty reply reveals neither the visitor's choice nor which parts of the menu are current. */
class Index implements HttpPostActionInterface
{
    /**
     * @param Http $request
     * @param RenderedRequest $store
     * @param Inbox $inbox
     * @param ResultFactory $results
     */
    public function __construct(
        private readonly Http $request,
        private readonly RenderedRequest $store,
        private readonly Inbox $inbox,
        private readonly ResultFactory $results
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        try {
            $this->inbox->take(
                $this->store->storeId(),
                $this->request->isXmlHttpRequest(),
                (string)$this->request->getHeader('Content-Type'),
                (string)$this->request->getContent()
            );
        } catch (NoSuchEntityException) {
            return $this->emptyReply();
        }

        return $this->emptyReply();
    }

    /**
     * Keep the reply outside shared caches.
     *
     * @return ResultInterface
     */
    private function emptyReply(): ResultInterface
    {
        $result = $this->results->create(ResultFactory::TYPE_RAW);
        if ($result instanceof Raw) {
            $result->setContents('');
        }

        return $result->setHeader('Cache-Control', 'no-store', true)->setHttpResponseCode(204);
    }
}
