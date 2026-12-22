<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * The icon or the picture an entry shows beside its title
 *
 * The icon is drawn inline, hidden from screen readers; the picture adds nothing to what the title says, so it has
 * no text of its own. An entry with a picture shows the picture.
 */
class EntryBeside
{
    private const PICTURE_TEMPLATE = 'Hryvinskyi_MegaMenuFrontend::menu/picture.phtml';
    private const PICTURE_CLASS = 'mm__pic';

    /**
     * @param PartIconDrawings $drawings
     * @param PictureAttributes $pictureAttributes
     * @param Partials $partials
     */
    public function __construct(
        private readonly PartIconDrawings $drawings,
        private readonly PictureAttributes $pictureAttributes,
        private readonly Partials $partials
    ) {
    }

    /**
     * Render what an entry shows beside its title
     *
     * @param WrittenEntryInterface $entry
     * @param bool $lazy Whether its picture loads only when it nears the screen
     * @return string '' when the entry shows neither, or its icon has no drawing
     */
    public function of(WrittenEntryInterface $entry, bool $lazy): string
    {
        $picture = $this->pictureOf($entry, $lazy);
        if ($picture === []) {
            $design = $entry->getDesign();

            return $design === null || $design->getIcon() === ''
                ? ''
                : $this->drawings->of($design->getIcon(), $design->getIconSet());
        }

        return $this->partials->render(self::PICTURE_TEMPLATE, ['picture' => $picture]);
    }

    /**
     * Get the attributes of the picture an entry shows beside its title
     *
     * @param WrittenEntryInterface $entry
     * @param bool $lazy Whether it loads only when it nears the screen
     * @return array<string, string> Attribute name → value, not yet escaped; empty when the entry shows no picture
     */
    public function pictureOf(WrittenEntryInterface $entry, bool $lazy): array
    {
        $picture = $entry->getDesign()?->getPicture();

        return $picture === null ? [] : ['class' => self::PICTURE_CLASS] + $this->pictureAttributes->of(
            $picture->getUrl(),
            $picture->getUrl2x(),
            $picture->getWidth(),
            $picture->getHeight(),
            '',
            $lazy
        );
    }
}
