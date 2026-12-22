<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\Controller\ResultInterface;

/**
 * The headers every answer about a draft carries, whatever it answers
 *
 * No copy of the answer is kept, by this shop or by anything in front of it: a draft changes while a person edits it,
 * so a copy from a moment ago would be read as the draft. Search engines are told not to index it, the browser is told
 * to read it as nothing but the type it says it is, and the shop is not told which page the person came from: the
 * address of a render is the only permission it has, and a referrer would hand it to whoever is linked next.
 */
class PreviewHeaders
{
    private const ROBOTS = 'X-Robots-Tag';
    private const NOT_INDEXED = 'noindex';
    private const REFERRER = 'Referrer-Policy';
    private const NO_REFERRER = 'no-referrer';
    private const CACHING = 'Cache-Control';
    private const KEPT_BY_NOBODY = 'no-store, no-cache, must-revalidate';
    private const OLD_CACHING = 'Pragma';
    private const OLD_KEPT_BY_NOBODY = 'no-cache';
    private const CONTENT_TYPE_OPTIONS = 'X-Content-Type-Options';
    private const NO_SNIFFING = 'nosniff';

    /**
     * Tell everything between the shop and the screen that the answer is that screen's alone
     *
     * @param ResultInterface $result
     * @return ResultInterface
     */
    public function ofTheEditorAlone(ResultInterface $result): ResultInterface
    {
        return $result
            ->setHeader(self::ROBOTS, self::NOT_INDEXED, true)
            ->setHeader(self::REFERRER, self::NO_REFERRER, true)
            ->setHeader(self::CACHING, self::KEPT_BY_NOBODY, true)
            ->setHeader(self::OLD_CACHING, self::OLD_KEPT_BY_NOBODY, true)
            ->setHeader(self::CONTENT_TYPE_OPTIONS, self::NO_SNIFFING, true);
    }
}
