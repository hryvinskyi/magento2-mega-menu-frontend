<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Controller\Outline;

use Hryvinskyi\MegaMenuFrontend\Model\Render\OutlineStyles;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Store\Model\StoreManagerInterface;

class Index implements HttpGetActionInterface
{
    /**
     * @param RequestInterface $request
     * @param StoreManagerInterface $stores
     * @param OutlineStyles $styles
     * @param ResultFactory $results
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly StoreManagerInterface $stores,
        private readonly OutlineStyles $styles,
        private readonly ResultFactory $results
    ) {
    }

    /**
     * Return a private stylesheet, empty for an ordinary visit.
     *
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $result = $this->results->create(ResultFactory::TYPE_RAW);
        if ($result instanceof Raw) {
            $result->setContents($this->styles->of(
                (int)$this->stores->getStore()->getId(),
                $this->request->getParam('menu')
            ));
        }

        return $result->setHeader('Content-Type', 'text/css; charset=utf-8', true)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0', true)
            ->setHeader('Cross-Origin-Resource-Policy', 'same-origin', true)
            ->setHeader('X-Robots-Tag', 'noindex', true);
    }
}
