<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamilyInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Helper\SecureHtmlRenderer;

/**
 * A published menu's own styles as a link to its stylesheet
 *
 * The address names the content of the stylesheet, so a browser keeps it and asks for it once, however many pages link
 * it. The content is what the address is answered with: the styles of the whole menu as it is written, whatever part
 * of it this visitor is shown. The written menu says whether there is a stylesheet at all, so a menu without one
 * links nothing, asks for no stylesheet that is not there and costs nothing here. The link is a tag of the platform's
 * renderer, which escapes the address it holds.
 */
class LinkedOwnStyles implements OwnStylesInterface
{
    /**
     * @param WrittenMenuProviderInterface $provider Remembers the menus this request read
     * @param MenuOwnStyles $styles
     * @param StylesAddress $address
     * @param SecureHtmlRenderer $tags
     */
    public function __construct(
        private readonly WrittenMenuProviderInterface $provider,
        private readonly MenuOwnStyles $styles,
        private readonly StylesAddress $address,
        private readonly SecureHtmlRenderer $tags
    ) {
    }

    /**
     * @inheritDoc
     */
    public function tagOf(WrittenMenuInterface $menu, ?ThemeFamilyInterface $family): string
    {
        $head = $menu->getHead();
        if ($head->getStylesHash() === '') {
            return '';
        }
        try {
            $css = $this->styles->of($this->provider->menuOf($head), $family);
        } catch (NoSuchEntityException) {
            return '';
        }

        return $css === '' ? '' : $this->tags->renderTag('link', [
            'rel' => 'stylesheet',
            'href' => $this->address->urlOf($head->getCode(), hash(StylesAddress::CONTENT_HASH, $css)),
        ]);
    }
}
