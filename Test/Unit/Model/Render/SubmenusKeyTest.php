<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuFrontend\Model\Render\SubmenusKey;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The key a browser keeps the submenus it received under: another one for whatever changes which submenus a
 * visitor is answered with or which panels the page holds, the same one when only a submenu's content changed
 */
class SubmenusKeyTest extends TestCase
{
    /**
     * @return array<string, array{array{int, string, string, string, string}, bool}> The store view, the vary
     *         string, the variant's key, the bar's hash and the submenus' hash; whether the key is another one
     */
    public static function changes(): array
    {
        return [
            'another store view' => [[2, 'a-guest', 'variant-a', 'bar-a', 'submenus-a'], true],
            'another vary string: another group or currency' =>
                [[1, 'a-wholesaler', 'variant-a', 'bar-a', 'submenus-a'], true],
            'another variant' => [[1, 'a-guest', 'variant-b', 'bar-a', 'submenus-a'], true],
            'another bar' => [[1, 'a-guest', 'variant-a', 'bar-b', 'submenus-a'], true],
            'only a submenu changed' => [[1, 'a-guest', 'variant-a', 'bar-a', 'submenus-b'], false],
        ];
    }

    /**
     * @param array{int, string, string, string, string} $changed
     */
    #[DataProvider('changes')]
    public function testTheKeyChangesWithWhatTheAnswerAndThePanelsDependOn(array $changed, bool $another): void
    {
        $key = new SubmenusKey();
        $before = $key->of($this->head(1, 'bar-a', 'submenus-a'), 'variant-a', 'a-guest');

        $after = $key->of($this->head($changed[0], $changed[3], $changed[4]), $changed[2], $changed[1]);

        self::assertSame($another, $before !== $after);
    }

    private function head(int $storeId, string $barHash, string $submenusHash): WrittenHeadInterface
    {
        return $this->createConfiguredStub(WrittenHeadInterface::class, [
            'getStoreId' => $storeId,
            'getMenuId' => 7,
            'getBarHash' => $barHash,
            'getSubmenusHash' => $submenusHash,
        ]);
    }
}
