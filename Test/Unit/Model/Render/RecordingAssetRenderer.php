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
 * A renderer of the shop's assets that prints a marker for each style and script it is asked for, and records how
 * each was asked for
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
     * How each script was asked for, in order
     *
     * @var list<array{
     *     file: string,
     *     render: string,
     *     load: string,
     *     preload: bool,
     *     attributes: array<string, string>
     * }>
     */
    private array $scripts = [];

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
     * Get how each script was asked for, in order
     *
     * @return list<array{
     *     file: string,
     *     render: string,
     *     load: string,
     *     preload: bool,
     *     attributes: array<string, string>
     * }>
     */
    public function scripts(): array
    {
        return $this->scripts;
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
        $this->scripts[] = [
            'file' => $fileId,
            'render' => $renderType,
            'load' => $loadStrategy,
            'preload' => $preload,
            'attributes' => $options['attributes'] ?? [],
        ];

        return '[' . $renderType . ' ' . $loadStrategy . ' ' . $fileId . ']';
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
