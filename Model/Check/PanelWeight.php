<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

/**
 * What the pictures of a panel cost a visitor at once
 *
 * Pictures that wait are asked for when they can be seen: a panel without tabs asks for all of its own as it opens,
 * and one with tabs asks for a tab at a time, so its figure is that of its heaviest tab and no visitor loads more for
 * one. Pictures that do not wait come with the page, those of every tab together. A file shown twice is loaded once,
 * and a picture offered in two sizes weighs the heavier, the one a dense screen loads.
 *
 * @phpstan-import-type PictureShape from PrintedPicturesInterface
 * @phpstan-import-type PanelPicturesShape from PrintedPicturesInterface
 * @phpstan-type WeightShape array{bytes: int, pictures: int, per: string}
 */
class PanelWeight
{
    /**
     * What a figure is of: a panel as it opens, a tab as it opens, or a page with the panel closed
     */
    public const PER_PANEL = 'panel';
    public const PER_TAB = 'tab';
    public const PER_PAGE = 'page';

    /**
     * @param PictureBytesInterface $bytes
     */
    public function __construct(
        private readonly PictureBytesInterface $bytes
    ) {
    }

    /**
     * Weigh the pictures of a panel
     *
     * @param PanelPicturesShape $panel
     * @param int $storeId The store view that prints it
     * @return WeightShape The bytes, the number of pictures, and what the two are of
     */
    public function of(array $panel, int $storeId): array
    {
        if (!$panel['waits']) {
            return $this->weigh([...$panel['shared'], ...array_merge(...$panel['tabs'])], $storeId, self::PER_PAGE);
        }
        if ($panel['tabs'] === []) {
            return $this->weigh($panel['shared'], $storeId, self::PER_PANEL);
        }
        $heaviest = ['bytes' => 0, 'pictures' => 0, 'per' => self::PER_TAB];
        foreach ($panel['tabs'] as $tab) {
            $weight = $this->weigh([...$panel['shared'], ...$tab], $storeId, self::PER_TAB);
            if ([$weight['bytes'], $weight['pictures']] > [$heaviest['bytes'], $heaviest['pictures']]) {
                $heaviest = $weight;
            }
        }

        return $heaviest;
    }

    /**
     * Weigh pictures loaded together, each file once
     *
     * @param list<PictureShape> $pictures
     * @param int $storeId
     * @param string $per
     * @return WeightShape
     */
    private function weigh(array $pictures, int $storeId, string $per): array
    {
        $files = array_column($pictures, null, 'src');
        $bytes = 0;
        foreach ($files as $picture) {
            $bytes += $this->heavier($picture, $storeId);
        }

        return ['bytes' => $bytes, 'pictures' => count($files), 'per' => $per];
    }

    /**
     * What the heavier of the files a picture is offered in weighs
     *
     * @param PictureShape $picture
     * @param int $storeId
     * @return int
     */
    private function heavier(array $picture, int $storeId): int
    {
        $width = (int)($picture['width'] ?? 0);
        $height = (int)($picture['height'] ?? 0);
        $shown = $this->bytes->of($picture['src'] ?? '', $width, $height, $storeId);
        $twice = explode(' ', $picture['srcset'] ?? '')[0];

        return $twice === '' ? $shown : max($shown, $this->bytes->of($twice, 2 * $width, 2 * $height, $storeId));
    }
}
