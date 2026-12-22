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
use Magento\Framework\DomDocument\DomDocumentFactory;

/**
 * Whether every top of the bar with a submenu opens it from the keyboard and by touch
 *
 * Each store view prints the bar of its menu. A submenu needs a button that reports its state
 * (`aria-expanded`) and names a panel in the same entry (`aria-controls`). Entries from a category group share
 * one editable part, so missing buttons produce one error per part and store view. When all pass, the count
 * includes each opening entry once across store views.
 */
class KeyboardOpeners implements WrittenMenuCheckInterface
{
    public const CODE = 'keyboard_openers';

    private const OPENER = 'button';
    private const SAYS_OPEN = 'aria-expanded';
    private const NAMES_PANEL = 'aria-controls';
    private const PANEL = 'data-mm-panel';

    /**
     * @param EntryMarkupInterface $markup
     * @param DomDocumentFactory $documents
     * @param FindingFactoryInterface $findings
     */
    public function __construct(
        private readonly EntryMarkupInterface $markup,
        private readonly DomDocumentFactory $documents,
        private readonly FindingFactoryInterface $findings
    ) {
    }

    /**
     * @inheritDoc
     */
    public function findingsIn(array $menus): array
    {
        $opening = [];
        $errors = [];
        foreach ($menus as $menu) {
            $markup = $this->markup->of($menu);
            $reported = [];
            foreach ($menu->getEntries() as $entry) {
                if ($entry->getSubmenu() === null) {
                    continue;
                }
                $key = $entry->getKey();
                if ($this->hasOpener($markup[$key] ?? '')) {
                    $opening[$key] = true;
                    continue;
                }
                $partId = $entry->getPartId();
                if (!isset($reported[$partId])) {
                    $reported[$partId] = true;
                    $errors[] = $this->findings->create(
                        self::CODE,
                        FindingTone::Error,
                        $partId,
                        $menu->getHead()->getStoreId()
                    );
                }
            }
        }

        return $errors !== []
            ? $errors
            : [$this->findings->create(self::CODE, FindingTone::Ok, null, null, ['items' => count($opening)])];
    }

    /**
     * Whether an entry's markup carries a button that says whether its submenu is open and names the panel
     *
     * @param string $markup
     * @return bool
     */
    private function hasOpener(string $markup): bool
    {
        if (trim($markup) === '') {
            return false;
        }
        $document = $this->documents->create();
        $document->loadHTML(
            '<?xml encoding="UTF-8">' . $markup,
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET
        );
        foreach ($document->getElementsByTagName(self::OPENER) as $button) {
            $panelId = $button->getAttribute(self::NAMES_PANEL);
            if ($button->hasAttribute(self::SAYS_OPEN)
                && $panelId !== ''
                && $document->getElementById($panelId)?->hasAttribute(self::PANEL)
            ) {
                return true;
            }
        }

        return false;
    }
}
