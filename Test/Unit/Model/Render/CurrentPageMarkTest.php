<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\MegaMenuFrontend\Model\Render\CurrentPageMark;
use Magento\Framework\Escaper;
use Magento\Framework\ZendEscaper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The link to the page being viewed is marked as the current page in a menu printed once for every page: the
 * printed links name what they lead to, and the page names what it is
 */
class CurrentPageMarkTest extends TestCase
{
    /**
     * @return array<string, array{int|null, string|null, string, string}>
     */
    public static function pages(): array
    {
        $bags = '<a href="/bags.html" data-mm-target="c12">Bags</a>';
        $bag = '<a href="/bag.html" data-mm-target="c1">Bag</a>';
        $about = '<a href="/about/us" data-mm-target="pabout&#x2F;us">About</a>';

        return [
            'the page of a category marks the link to that category' => [
                12,
                null,
                $bag . $bags,
                $bag . '<a href="/bags.html" data-mm-target="c12" aria-current="page">Bags</a>',
            ],
            'the page of a category marks no link to a category whose id starts the same' => [
                1,
                null,
                $bags,
                $bags,
            ],
            'a CMS page marks the link to it, whatever characters its identifier holds' => [
                null,
                'about/us',
                $bags . $about,
                $bags . '<a href="/about/us" data-mm-target="pabout&#x2F;us" aria-current="page">About</a>',
            ],
            'a page that is neither a category nor a CMS page marks nothing' => [
                null,
                null,
                $bags . $about,
                $bags . $about,
            ],
        ];
    }

    #[DataProvider('pages')]
    public function testTheLinkToThePageViewedIsMarkedAsTheCurrentPage(
        ?int $categoryId,
        ?string $cmsPage,
        string $printed,
        string $marked
    ): void {
        $escaper = $this->createStub(Escaper::class);
        $escaper->method('escapeHtmlAttr')->willReturnCallback(
            static fn (string $text): string => (new ZendEscaper())->escapeHtmlAttr($text)
        );
        $mark = new CurrentPageMark($escaper);

        self::assertSame($marked, $mark->mark($printed, $mark->targetOf($categoryId, $cmsPage)));
    }
}
