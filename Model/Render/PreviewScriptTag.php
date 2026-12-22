<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\Serialize\SerializerInterface;

/**
 * The tag that loads the script of a render of a draft, told the origin of the screen that shows the render, and the
 * parts the render's visit hid, which the script tells that screen
 *
 * Beside them the script is handed what it needs to swap in a newer draft without loading the page again: the
 * address it fetches the menu alone from, whether the draft the page was asked to draw is no longer kept, and the
 * drawing of the plus sign it puts on the buttons it adds to the menu, drawn here from the menu's icon set in a
 * template no browser renders until the script copies it.
 *
 * The script tells that screen what a person does in the menu, so it is needed once the render can be clicked and
 * not before: it is fetched as a file of its own, which the browser keeps for every render after this one, and run
 * once the page is parsed rather than in the middle of it. It is not printed inline, because a render of a draft is
 * answered fresh for every request and the file would travel with each of them.
 *
 * The origin is handed to the script as an attribute of the tag, escaped by the renderer of the shop's assets like
 * everything else it prints, so the page's content security policy treats the tag as the platform's own. The hidden
 * parts precede it as a block of JSON data, which no browser runs, printed by a serializer that escapes the
 * characters that could close the element. A render whose address names no screen asks for no script and prints no
 * parts at all: without an origin to tell, a script would have nothing to do, and nothing of it must reach a page that
 * is not a render.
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
     * The element the script reads the hidden parts from, and the end of a block of JSON data
     */
    private const HIDDEN_PARTS = '<script type="application/json" data-mm-hidden>';
    private const DATA_END = '</script>';

    /**
     * The element the script reads the rest of what it is handed from
     */
    private const CONFIG = '<script type="application/json" data-mm-preview>';

    /**
     * The template the drawing of the plus sign stands in, and the name of that drawing
     */
    private const ADD_GLYPH = '<template data-mm-glyph="add">';
    private const ADD_GLYPH_END = '</template>';
    private const ADD = 'add';

    /**
     * @param AssetRendererInterface $renderer
     * @param SerializerInterface $serializer A serializer that escapes `<` and `>` in its JSON
     * @param PartIconDrawings $icons
     */
    public function __construct(
        private readonly AssetRendererInterface $renderer,
        private readonly SerializerInterface $serializer,
        private readonly PartIconDrawings $icons
    ) {
    }

    /**
     * Get the tags that hand the script the parts the render hid and load it, told whom to tell what is done
     *
     * @param string|null $editorOrigin The origin of the screen that shows the render; null when it names none
     * @param list<string> $hiddenParts The parts the render's visit is not shown
     * @param string|null $fragmentAddress The address the menu alone is fetched from
     * @param bool $expired Whether the draft the page was asked to draw is no longer kept
     * @return string '' when the render names no screen
     */
    public function tag(?string $editorOrigin, array $hiddenParts, ?string $fragmentAddress, bool $expired): string
    {
        if ($editorOrigin === null) {
            return '';
        }

        $script = $this->renderer->renderScript(
            self::SCRIPT,
            AssetRendererInterface::RENDER_EXTERNAL,
            AssetRendererInterface::LOAD_DEFER,
            AssetRendererInterface::PRELOAD_DISABLED,
            [],
            ['attributes' => [self::EDITOR_ORIGIN => $editorOrigin]]
        );

        $config = $this->serializer->serialize([
            'editorOrigin' => $editorOrigin,
            'fragmentAddress' => $fragmentAddress,
            'expired' => $expired,
            'addBlock' => (string)__('Add a block'),
        ]);

        return self::HIDDEN_PARTS . $this->serializer->serialize($hiddenParts) . self::DATA_END
            . self::CONFIG . $config . self::DATA_END
            . self::ADD_GLYPH . $this->icons->of(self::ADD) . self::ADD_GLYPH_END
            . $script;
    }
}
