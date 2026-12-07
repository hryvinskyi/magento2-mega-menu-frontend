<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Api\AdapterBootstrapInterface;

/**
 * How a script adapter is started, configured by a virtual type's arguments: the template printed after the menu's
 * `nav`, and the attributes the adapter needs on it
 */
class TemplateAdapterBootstrap implements AdapterBootstrapInterface
{
    /**
     * @param string $template The template that starts the script; '' starts nothing
     * @param array<string,string> $rootAttributes Attribute name → value the adapter needs on the `nav`
     */
    public function __construct(
        private readonly string $template = '',
        private readonly array $rootAttributes = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getTemplate(): string
    {
        return $this->template;
    }

    /**
     * @inheritDoc
     */
    public function getRootAttributes(): array
    {
        return $this->rootAttributes;
    }
}
