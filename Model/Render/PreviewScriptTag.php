<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;

/**
 * The tag that loads the script of a render of a draft, told the origin of the screen that shows the render
 *
 * The script tells that screen what a person does in the menu, so it is needed once the render can be clicked and
 * not before: it is fetched as a file of its own, which the browser keeps for every render after this one, and run
 * once the page is parsed rather than in the middle of it. It is not printed inline, because a render of a draft is
 * answered fresh for every request and the file would travel with each of them.
 *
 * The origin is handed to the script as an attribute of the tag, escaped by the renderer of the shop's assets like
 * everything else it prints, so the page's content security policy treats the tag as the platform's own. A render
 * whose address names no screen asks for no script at all: without an origin to tell, a script would have nothing
 * to do, and nothing of it must reach a page that is not a render.
 */
class PreviewScriptTag
{
    /**
     * The script this module ships for a render of a draft
     */
    private const SCRIPT = 'Hryvinskyi_MegaMenuFrontend::js/preview.js';

    /**
     * The attribute the script reads the origin of the screen from
     */
    private const EDITOR_ORIGIN = 'data-mm-editor';

    /**
     * @param AssetRendererInterface $renderer
     */
    public function __construct(
        private readonly AssetRendererInterface $renderer
    ) {
    }

    /**
     * Get the tag that loads the script, told where to tell what is done in the menu
     *
     * @param string|null $editorOrigin The origin of the screen that shows the render; null when it names none
     * @return string '' when the render names no screen
     */
    public function tag(?string $editorOrigin): string
    {
        if ($editorOrigin === null) {
            return '';
        }

        return $this->renderer->renderScript(
            self::SCRIPT,
            AssetRendererInterface::RENDER_EXTERNAL,
            AssetRendererInterface::LOAD_DEFER,
            AssetRendererInterface::PRELOAD_DISABLED,
            [],
            ['attributes' => [self::EDITOR_ORIGIN => $editorOrigin]]
        );
    }
}
