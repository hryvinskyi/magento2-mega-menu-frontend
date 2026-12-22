<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Plugin;

use Hryvinskyi\MegaMenuFrontend\Model\Render\StylesAddress;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http;

/**
 * Lets a browser keep a menu's own stylesheet for good when its address names the content it is answered with
 *
 * The page cache answers a copy without running the controller and tells browsers to keep nothing, so the lifetime is
 * decided here, as the answer is sent, from the answer itself. An address that names another content than the one
 * answered — of a page printed before the menu's styles changed — is answered with the styles as they are now and
 * keeps the lifetime every other answer has, so it is asked for again on the next page.
 */
class KeepNamedStylesheet
{
    private const STYLESHEET = 'text/css';
    private const ONE_YEAR = 31536000;
    private const FOR_GOOD = 'public, max-age=' . self::ONE_YEAR . ', immutable';

    /**
     * @param RequestInterface $request
     */
    public function __construct(private readonly RequestInterface $request)
    {
    }

    /**
     * Set the lifetime of a stylesheet that is the one its address names
     *
     * @param Http $subject
     * @return void
     */
    public function beforeSendResponse(Http $subject): void
    {
        $type = $subject->getHeader('Content-Type');
        if (!$type instanceof HeaderInterface || !str_starts_with($type->getFieldValue(), self::STYLESHEET)) {
            return;
        }
        $content = $subject->getContent();
        if (!is_string($content)
            || $this->request->getParam(StylesAddress::VERSION) !== hash(StylesAddress::CONTENT_HASH, $content)
        ) {
            return;
        }
        $subject->setPublicHeaders(self::ONE_YEAR);
        $subject->setHeader('Cache-Control', self::FOR_GOOD, true);
    }
}
