<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Unit\Model\Render;

use Hryvinskyi\ThemeAssets\Api\AssetRendererInterface;
use Magento\Framework\View\Asset\File;

/**
 * A renderer of the shop's assets that prints a marker for each style it is asked for and records its render type
 */
class RecordingAssetRenderer implements AssetRendererInterface
{
    /**
     * The render type of each style asked for, in order
     *
     * @var list<string>
     */
    private array $asked = [];

    /**
     * Get the render type of each style asked for, in order
     *
     * @return list<string>
     */
    public function asked(): array
    {
        return $this->asked;
    }

    /**
     * @inheritDoc
     */
    public function createAsset(string $fileId, array $params = []): File
    {
        throw new \LogicException('The menu creates no asset itself.');
    }

    /**
     * @inheritDoc
     */
    public function renderScript(
        string $fileId,
        string $renderType = self::RENDER_INLINE,
        string $loadStrategy = self::LOAD_SYNC,
        bool $preload = self::PRELOAD_DISABLED,
        array $params = [],
        array $options = []
    ): string {
        throw new \LogicException('The menu renders no script here.');
    }

    /**
     * @inheritDoc
     */
    public function renderStyle(
        string $fileId,
        string $renderType = self::RENDER_INLINE,
        bool $preload = self::PRELOAD_DISABLED,
        array $params = [],
        array $options = []
    ): string {
        $this->asked[] = $renderType;

        return '[' . $renderType . ' ' . $fileId . ']';
    }

    /**
     * @param string $fileId
     * @param array<string, mixed> $params
     * @return string
     */
    public function getContent(string $fileId, array $params = []): string
    {
        throw new \LogicException('The menu reads no asset itself.');
    }
}
