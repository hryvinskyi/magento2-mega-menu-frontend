<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ScriptAdapterInterface;

/**
 * A script adapter as the registry of adapters knows it: its code, its name and its name inside a sentence,
 * the constructor arguments of a virtual type
 *
 * How the adapter starts the menu is its bootstrap, registered apart under the same code.
 */
class ConfiguredScriptAdapter implements ScriptAdapterInterface
{
    /**
     * @param string $code The adapter's code, as the settings and a theme family name it
     * @param string $label The adapter's name as an admin reads it, a phrase to translate
     * @param string $nameInSentence What a menu is "opened with", a phrase to translate
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        private readonly string $nameInSentence
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__($this->label);
    }

    /**
     * @inheritDoc
     */
    public function getNameInSentence(): string
    {
        return (string)__($this->nameInSentence);
    }
}
