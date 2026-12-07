<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Storefront;

use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Hryvinskyi\MegaMenuFrontend\Block\Menu;
use Hryvinskyi\MegaMenuFrontend\Model\Render\FamilyPresentations;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PrintedNav;
use Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture\PublishedMenus as Menus;
use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractController;

/**
 * The menu's styles on a page of the shop, whose theme is of the standard family: the critical style of the bar's
 * breakpoint inline right before the `nav`, inside the menu's own print, and the family's one full stylesheet linked
 * where it holds back nothing — at the end of the page for the header's menu, right after its `nav` for a menu
 * placed by hand; and the critical style of each breakpoint of the family switching at the width the family gives
 * that breakpoint, so the bar the styles draw starts where the script is told it does
 */
#[AppArea('frontend'), DbIsolation(true)]
class MenuStylesTest extends AbstractController
{
    private const CRITICAL = 'Hryvinskyi_MegaMenuFrontend::css/standard/critical-%s.css';
    private const STYLESHEET = '/Hryvinskyi_MegaMenuFrontend/css/standard/menu.css';

    public function testThePageInlinesTheBarsCriticalStyleBeforeTheNavAndLinksTheStylesheetOnceAfterItsContent(): void
    {
        Menus::inHeader('Styled header', [Menus::item('i_sale', 'Sale')]);

        $this->dispatch('/');

        $page = $this->parsed($this->body());
        $nav = $this->one($page, '//nav[@data-mm]');
        self::assertSame(
            [
                'the element before the nav' => 'style',
                'its rules' => $this->critical('m'),
                "the nav's breakpoint" => true,
                'stylesheet links' => 1,
                'stylesheet links after the content' => 1,
            ],
            [
                'the element before the nav' => $nav->previousElementSibling?->tagName,
                'its rules' => $nav->previousElementSibling?->textContent,
                "the nav's breakpoint" => in_array('mm--bar-m', PrintedNav::classes($nav), true),
                'stylesheet links' => $this->found($page, '//link' . $this->stylesheet()),
                'stylesheet links after the content' => $this->found(
                    $page,
                    "//main[@id='maincontent']/following::link" . $this->stylesheet()
                ),
            ]
        );
    }

    public function testAMenuWhoseDesignStartsTheBarAtLargePrintsTheCriticalStyleOfThatBreakpointAndNoLink(): void
    {
        Menus::inHeader('Late bar', [Menus::item('i_sale', 'Sale')], ['from' => ['standard' => 'l']]);

        $printed = PrintedNav::of($this->printed([]));
        $nav = $printed->nav();

        self::assertSame(
            [
                'the element before the nav' => 'style',
                'its rules' => $this->critical('l'),
                "the nav's breakpoint" => true,
                'stylesheet links in the print' => false,
            ],
            [
                'the element before the nav' => $nav->previousElementSibling?->tagName,
                'its rules' => $nav->previousElementSibling?->textContent,
                "the nav's breakpoint" => in_array('mm--bar-l', PrintedNav::classes($nav), true),
                'stylesheet links in the print' => $printed->has('//link'),
            ]
        );
    }

    public function testAMenuPlacedByHandLinksTheStylesheetRightAfterItsNav(): void
    {
        $menu = Menus::byHand('Footer links', [Menus::item('i_contact', 'Contact us')]);

        $after = PrintedNav::of($this->printed(['menu_code' => $menu->getCode()]))->nav()->nextElementSibling;

        self::assertSame(
            ['element' => 'link', 'rel' => 'stylesheet', 'the full stylesheet' => true],
            [
                'element' => $after?->tagName,
                'rel' => $after?->getAttribute('rel'),
                'the full stylesheet' => str_ends_with((string)$after?->getAttribute('href'), self::STYLESHEET),
            ]
        );
    }

    public function testTheCriticalStyleOfEachBreakpointOfTheFamilySwitchesAtTheWidthTheFamilyGivesIt(): void
    {
        $family = Menus::get(ThemeFamiliesInterface::class)->ofStore(Menus::STORE_VIEW);
        self::assertNotNull($family, 'The shop\'s theme has no family.');
        $presentation = Menus::get(FamilyPresentations::class)->ofFamily($family->getCode());
        self::assertNotNull($presentation, 'The family brings no presentation.');
        $renderer = Menus::get(AssetRendererInterface::class);

        $expected = [];
        $switchesAt = [];
        foreach ($family->getBreakpoints() as $name => $width) {
            $rules = $renderer->getContent($presentation->getCriticalStyle($name));
            $expected[$name] = [$width];
            $switchesAt[$name] = $this->widthsScoping($rules, 'mm--bar-' . $name);
        }

        self::assertSame($expected, $switchesAt);
    }

    /**
     * The widths at which the media blocks holding rules of a class switch, in pixels, each once
     *
     * A block from a width up names it (`min-width:768px`); a block below a width names its last pixel before it
     * (`max-width:767.98px`).
     *
     * @param string $css
     * @param string $class
     * @return list<int>
     */
    private function widthsScoping(string $css, string $class): array
    {
        $widths = [];
        foreach ($this->mediaBlocks($css) as [$condition, $body]) {
            if (!preg_match('/\.' . preg_quote($class, '/') . '(?![\w-])/', $body)) {
                continue;
            }
            preg_match_all('/(min|max)-width:\s*([\d.]+)px/', $condition, $found, PREG_SET_ORDER);
            foreach ($found as [, $bound, $pixels]) {
                $widths[] = $bound === 'min' ? (int)$pixels : (int)round((float)$pixels + 0.02);
            }
        }
        $widths = array_values(array_unique($widths));
        sort($widths);

        return $widths;
    }

    /**
     * The top-level media blocks of a style sheet, each its condition and its body
     *
     * @param string $css
     * @return list<array{string, string}>
     */
    private function mediaBlocks(string $css): array
    {
        $blocks = [];
        $at = 0;
        while (($start = strpos($css, '@media', $at)) !== false) {
            $open = strpos($css, '{', $start);
            if ($open === false) {
                break;
            }
            $depth = 0;
            $end = $open;
            $length = strlen($css);
            for ($index = $open; $index < $length; $index++) {
                $depth += $css[$index] === '{' ? 1 : ($css[$index] === '}' ? -1 : 0);
                if ($depth === 0) {
                    $end = $index;
                    break;
                }
            }
            $blocks[] = [substr($css, $start, $open - $start), substr($css, $open + 1, $end - $open - 1)];
            $at = $end + 1;
        }

        return $blocks;
    }

    /**
     * The rules of the critical style of a breakpoint, as the renderer reads the file; never empty
     *
     * @param string $breakpoint
     * @return string
     */
    private function critical(string $breakpoint): string
    {
        $rules = Menus::get(AssetRendererInterface::class)->getContent(sprintf(self::CRITICAL, $breakpoint));
        self::assertNotSame('', $rules, 'The critical style of ' . $breakpoint . ' is not there.');

        return $rules;
    }

    /**
     * The XPath condition of a link to the family's full stylesheet
     *
     * @return string
     */
    private function stylesheet(): string
    {
        return "[@rel='stylesheet'][contains(@href, '" . self::STYLESHEET . "')]";
    }

    /**
     * What a menu block prints, as a new request prints it
     *
     * @param array<string, string> $data The block's data
     * @return string
     */
    private function printed(array $data): string
    {
        Menus::newRequest();
        $block = Menus::get(LayoutInterface::class)->createBlock(Menu::class, 'styled.menu', ['data' => $data]);
        self::assertInstanceOf(Menu::class, $block);

        return $block->toHtml();
    }

    private function parsed(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);

        return new \DOMXPath($document);
    }

    private function one(\DOMXPath $page, string $expression): \DOMElement
    {
        $found = $page->query($expression);
        $element = $found === false ? null : $found->item(0);
        self::assertInstanceOf(\DOMElement::class, $element, 'The page holds no ' . $expression);

        return $element;
    }

    private function found(\DOMXPath $page, string $expression): int
    {
        $found = $page->query($expression);

        return $found === false ? 0 : $found->length;
    }

    private function body(): string
    {
        $response = $this->getResponse();
        self::assertInstanceOf(HttpResponse::class, $response);

        return (string)$response->getBody();
    }
}
