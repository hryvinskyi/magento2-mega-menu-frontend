<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Asset;

use Magento\Deploy\Package\Package;
use Magento\Deploy\Package\PackageFile;
use Magento\Deploy\Package\Processor\ProcessorInterface;

/**
 * Has a static deploy publish the menu's styles for each theme whose breakpoints are its own
 *
 * A deploy may publish a file once and let the themes that do not replace it share that copy. A style of the menu
 * switches at the widths of the theme it is published for, so a theme that states its own takes the style into its
 * package as a file of its own, as it would a file it replaces.
 */
class OwnStylesInPackage implements ProcessorInterface
{
    private const TYPE = 'css';

    /**
     * @param FamilyStyles $styles
     */
    public function __construct(private readonly FamilyStyles $styles)
    {
    }

    /**
     * @inheritDoc
     *
     * @param Package $package
     * @param array<string,mixed> $options
     * @return bool
     */
    public function process(Package $package, array $options): bool
    {
        $theme = $package->getThemeModel();
        if ($theme === null) {
            return true;
        }
        foreach ($package->getParentFiles(self::TYPE) as $shared) {
            if (!$this->isIn($package, $shared)
                && $this->styles->changedWidths($shared->getDeployedFileId(), $theme) !== []
            ) {
                $this->give($package, $shared);
            }
        }

        return true;
    }

    /**
     * Whether a package brings a file of its own in the place of a shared one
     *
     * @param Package $package
     * @param PackageFile $shared
     * @return bool
     */
    private function isIn(Package $package, PackageFile $shared): bool
    {
        $file = $package->getFile($shared->getFileId());

        return $file instanceof PackageFile && $file->getOrigPackage() === $package;
    }

    /**
     * Take a shared file into a package as a file of its own
     *
     * @param Package $package
     * @param PackageFile $shared
     * @return void
     */
    private function give(Package $package, PackageFile $shared): void
    {
        $own = clone $shared;
        $own->setArea($package->getArea());
        $own->setTheme($package->getTheme());
        $own->setLocale($package->getLocale());
        $own->setPackage($package);
    }
}
