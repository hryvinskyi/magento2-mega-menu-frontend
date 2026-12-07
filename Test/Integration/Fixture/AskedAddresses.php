<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Laminas\Http\Header\HeaderInterface;
use Magento\Framework\App\PageCache\Identifier as PageIdentifier;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\PageCache\Model\Cache\Type as FullPageCache;
use PHPUnit\Framework\Assert;

/**
 * Addresses asked of the application the way a browser asks them, and what the answer and the page cache hold
 *
 * For a controller test whose application holds one request: the request is given the whole address, so that the
 * page cache tells two addresses apart as it does for a browser, and the page cache's copy of the address is removed
 * first, so that the answer is rendered.
 */
trait AskedAddresses
{
    /**
     * Ask the application for an address its page cache does not hold
     *
     * @param string $url The address as a page names it, absolute or from the root
     * @param string $method
     * @return string The identifier the page cache keeps the answer under
     */
    private function askUncached(string $url, string $method = 'GET'): string
    {
        $request = $this->getRequest();
        Assert::assertInstanceOf(HttpRequest::class, $request);
        $path = (string)preg_replace('#^/index\.php#', '', (string)parse_url($url, PHP_URL_PATH));
        $query = (string)parse_url($url, PHP_URL_QUERY);
        $uri = $query === '' ? $path : $path . '?' . $query;
        $request->setMethod($method);
        $request->setUri('http://localhost' . $uri);
        $request->setRequestUri($uri);
        $identifier = PublishedMenus::get(PageIdentifier::class)->getValue();
        PublishedMenus::get(FullPageCache::class)->remove($identifier);
        $this->dispatch($uri);

        return $identifier;
    }

    /**
     * Whether the page cache holds a copy under an identifier
     *
     * @param string $identifier
     * @return bool
     */
    private function isCached(string $identifier): bool
    {
        return PublishedMenus::get(FullPageCache::class)->load($identifier) !== false;
    }

    /**
     * @return list<string>
     */
    private function answerTags(): array
    {
        $header = $this->answerHeader('X-Magento-Tags');

        return $header === '' ? [] : explode(',', $header);
    }

    /**
     * @param string $name
     * @return string '' when the answer has no such header
     */
    private function answerHeader(string $name): string
    {
        $header = $this->answer()->getHeader($name);

        return $header instanceof HeaderInterface ? (string)$header->getFieldValue() : '';
    }

    private function answerBody(): string
    {
        return (string)$this->answer()->getBody();
    }

    private function answer(): HttpResponse
    {
        $response = $this->getResponse();
        Assert::assertInstanceOf(HttpResponse::class, $response);

        return $response;
    }
}
