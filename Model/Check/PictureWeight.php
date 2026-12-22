<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\WrittenMenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;

/**
 * The heaviest panel: the item of the bar whose pictures cost a visitor the most at once
 *
 * The pictures are those the storefront prints, so a product's, a category tile's and a banner's count alike, and
 * each panel is weighed as a visitor loads it (`PanelWeight`). Above 250 KB the finding is a warning, and up to it the
 * finding says ok; a menu whose panels show no picture says ok with nothing weighed. A panel is reported as the store
 * view that shows it heaviest does. The facts give the kilobytes rounded up, the number of pictures, whether the two
 * are of a panel, of a tab or of every page, and the number of links in the whole panel.
 */
class PictureWeight implements WrittenMenuCheckInterface
{
    public const CODE = 'picture_weight';

    private const MOST_KB = 250;
    private const KB = 1024;

    /**
     * @param FindingFactoryInterface $findings
     * @param PrintedPicturesInterface $pictures
     * @param PanelWeight $weight
     * @param PanelLinks $links
     */
    public function __construct(
        private readonly FindingFactoryInterface $findings,
        private readonly PrintedPicturesInterface $pictures,
        private readonly PanelWeight $weight,
        private readonly PanelLinks $links
    ) {
    }

    /**
     * @inheritDoc
     */
    public function findingsIn(array $menus): array
    {
        $heaviest = null;
        foreach ($menus as $menu) {
            foreach ($this->pictures->of($menu) as $panel) {
                $weight = $this->weight->of($panel, $menu->getHead()->getStoreId());
                if ($weight['pictures'] > 0 && ($heaviest === null || $weight['bytes'] > $heaviest['bytes'])) {
                    $heaviest = ['partId' => $panel['partId'], 'submenu' => $panel['submenu']] + $weight;
                }
            }
        }
        if ($heaviest === null) {
            return [$this->findings->create(self::CODE, FindingTone::Ok, null, null, ['kb' => 0, 'pictures' => 0])];
        }
        $kb = (int)ceil($heaviest['bytes'] / self::KB);

        return [$this->findings->create(
            self::CODE,
            $kb > self::MOST_KB ? FindingTone::Warn : FindingTone::Ok,
            $heaviest['partId'],
            null,
            [
                'kb' => $kb,
                'pictures' => $heaviest['pictures'],
                'per' => $heaviest['per'],
                'links' => $this->links->in($heaviest['submenu']),
            ]
        )];
    }
}
