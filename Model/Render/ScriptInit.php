<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\Serialize\SerializerInterface;

/**
 * The JSON of an init block of the platform's script library that starts one script on a printed menu's `nav`
 *
 * The block names the `nav` by the menu's identifier, so two prints of one menu on a page are both started, and the
 * library starts a script once per element however many blocks name it. The script receives an empty config: it
 * reads the menu's own config from the `nav`. The serializer is one that escapes `<` and `>`, so nothing in the JSON
 * can close the script element it is printed in.
 */
class ScriptInit
{
    /**
     * @param SerializerInterface $serializer A serializer that escapes `<` and `>` in its JSON
     */
    public function __construct(
        private readonly SerializerInterface $serializer
    ) {
    }

    /**
     * Get the init block's JSON that starts a script on the `nav` of a menu
     *
     * @param string $menuCode The menu's identifier
     * @param string $component The script's module id
     * @return string JSON
     */
    public function of(string $menuCode, string $component): string
    {
        return (string)$this->serializer->serialize([
            sprintf('nav[data-mm="%s"]', $menuCode) => [$component => (object)[]],
        ]);
    }
}
