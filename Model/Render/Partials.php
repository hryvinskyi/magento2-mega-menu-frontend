<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\TemplateFactory;

/**
 * Renders the partial templates of one printed menu through a single template block
 *
 * A menu prints one partial per entry and per submenu; a block object for each would cost an object, a layout
 * element and a template lookup per entry. Here one block, created on first use, renders them all, and each
 * template file is looked up once. Declared not shared: each print has its own.
 *
 * A template receives exactly the variables it is given: a name given to an earlier partial and not to this one
 * is reset to null. The names `block`, `fileName`, `dictionary` and `tmpBlock`, and those the template engine
 * provides to every template (`escaper`, `secureRenderer`, `localeFormatter`), cannot be used: the template engine
 * keeps its own value for them.
 */
class Partials
{
    /**
     * @var Template|null
     */
    private ?Template $block = null;

    /**
     * Template identifier → the file that prints it
     *
     * @var array<string, string>
     */
    private array $files = [];

    /**
     * The names given to the partials rendered so far
     *
     * @var array<string, null>
     */
    private array $given = [];

    /**
     * @param TemplateFactory $templates
     */
    public function __construct(
        private readonly TemplateFactory $templates
    ) {
    }

    /**
     * Render a partial template
     *
     * @param string $template A template identifier, such as `Vendor_Module::file.phtml`
     * @param array<string,mixed> $variables Each a variable of the template, by its name
     * @return string
     */
    public function render(string $template, array $variables): string
    {
        $block = $this->block();
        $this->files[$template] ??= (string)$block->getTemplateFile($template);
        $block->assign($variables + $this->given);
        $this->given += array_fill_keys(array_keys($variables), null);

        return (string)$block->fetchView($this->files[$template]);
    }

    /**
     * The block every partial is rendered through
     *
     * @return Template
     */
    private function block(): Template
    {
        return $this->block ??= $this->templates->create();
    }
}
