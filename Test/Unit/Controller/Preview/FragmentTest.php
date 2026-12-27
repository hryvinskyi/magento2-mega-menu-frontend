<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Controller\Preview;

use Hryvinskyi\MegaMenuFrontend\Controller\Preview\Fragment;
use Hryvinskyi\MegaMenuFrontend\Model\Render\PreviewFragment;
use Hryvinskyi\StorefrontPreview\Model\Answer\PreviewAccess;
use Hryvinskyi\StorefrontPreview\Model\Answer\PreviewHeaders;
use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\HTTP\PhpEnvironment\Response;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;
use Magento\Framework\Translate\InlineInterface;
use PHPUnit\Framework\TestCase;

/**
 * What the address of the menu alone answers: not found, with no body, where the address is not one this
 * installation signed; gone, with no body, where it names no draft that is still kept; the menu, its own styles and
 * its hidden parts as JSON otherwise — every answer kept by nobody, indexed by no search engine, read as nothing but
 * what it says it is and told no referrer
 *
 * @phpstan-type Answer array{nav: string, bottom: string, styles: string, hidden: list<string>}
 */
class FragmentTest extends TestCase
{
    private const ANSWER = [
        'nav' => '<nav data-mm="main"></nav>',
        'bottom' => '',
        'styles' => '.mm{}',
        'hidden' => ['i_trade'],
    ];

    public function testAnAddressThisInstallationDidNotSignIsNotFoundAndAnswersNothing(): void
    {
        self::assertSame(
            ['status' => 404, 'body' => ''] + $this->kept(),
            $this->asked(false, self::ANSWER)
        );
    }

    public function testAnAddressThatNamesNoDraftStillKeptIsGoneAndAnswersNothing(): void
    {
        self::assertSame(['status' => 410, 'body' => ''] + $this->kept(), $this->asked(true, null));
    }

    public function testAKeptDraftIsAnsweredAsTheMenuItsStylesAndItsHiddenParts(): void
    {
        self::assertSame(
            ['status' => 200, 'body' => (string)json_encode(self::ANSWER)] + $this->kept(),
            $this->asked(true, self::ANSWER)
        );
    }

    /**
     * The headers every answer of the address carries
     *
     * @return array<string, string>
     */
    private function kept(): array
    {
        return [
            'Cache-Control' => 'must-revalidate, no-cache, no-store',
            'X-Robots-Tag' => 'noindex',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ];
    }

    /**
     * The answer of the address, as a browser receives it
     *
     * @param bool $addressed Whether the address is one this installation signed
     * @param Answer|null $answer What the fragment answers for the draft it names
     * @return array<string, int|string>
     */
    private function asked(bool $addressed, ?array $answer): array
    {
        $fragment = $this->createStub(PreviewFragment::class);
        $fragment->method('isAddressed')->willReturn($addressed);
        $fragment->method('answer')->willReturn($answer);
        $results = $this->createStub(ResultFactory::class);
        $results->method('create')->willReturnCallback(
            fn (string $type): Raw|Json => $type === ResultFactory::TYPE_JSON
                ? new Json($this->createStub(InlineInterface::class), new JsonSerializer())
                : new Raw()
        );
        $response = new Response();

        $access = new PreviewAccess($results, new PreviewHeaders());
        (new Fragment($results, $fragment, $access))->execute()->renderResult($response);

        $read = ['status' => $response->getHttpResponseCode(), 'body' => (string)$response->getBody()];
        foreach (array_keys($this->kept()) as $name) {
            $header = $response->getHeader($name);
            $read[$name] = $header instanceof HeaderInterface ? $header->getFieldValue() : '';
        }

        return $read;
    }
}
