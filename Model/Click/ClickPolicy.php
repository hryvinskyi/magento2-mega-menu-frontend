<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Click;

use Hryvinskyi\MegaMenuApi\Api\Click\ClickConsentStatusInterface;
use Hryvinskyi\MegaMenuApi\Api\Click\ClickSettingsInterface;
use Hryvinskyi\MegaMenuFrontend\Api\ClickConsentInterface;
use Hryvinskyi\MegaMenuFrontend\Api\ClickPublisherInterface;

class ClickPolicy implements ClickConsentStatusInterface
{
    /**
     * @param ClickSettingsInterface $settings
     * @param array<ClickConsentInterface> $guards
     * @param array<ClickPublisherInterface> $publishers
     */
    public function __construct(
        private readonly ClickSettingsInterface $settings,
        private readonly array $guards = [],
        private readonly array $publishers = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function requiresConsent(int $storeId): bool
    {
        return ($this->browser($storeId) ?? []) !== [];
    }

    /**
     * Get the public consent checks for a store.
     *
     * @param int $storeId
     * @return list<array{api:string,category:string}>|null Null disables the listener.
     */
    public function browser(int $storeId): ?array
    {
        return $this->counts($storeId) ? $this->guards($storeId) : null;
    }

    /**
     * Get the consent checks a page must pass before it reports anything, whether or not clicks are counted.
     *
     * @param int $storeId
     * @return list<array{api:string,category:string}>
     */
    public function guards(int $storeId): array
    {
        $checks = [];
        if ($this->settings->consentRequired($storeId)) {
            foreach ($this->guards as $guard) {
                $check = $guard->browser($storeId);
                if ($check !== null) {
                    $checks[] = $check;
                }
            }
        }

        return $checks;
    }

    /**
     * Recheck consent on receipt, independently of the page's answer.
     *
     * @param int $storeId
     * @return bool
     */
    public function allows(int $storeId): bool
    {
        if ($this->settings->consentRequired($storeId)) {
            foreach ($this->guards as $guard) {
                if (!$guard->allows()) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Whether the store counts clicks; without that nothing is collected, not even for publishers.
     *
     * @param int $storeId
     * @return bool
     */
    public function counts(int $storeId): bool
    {
        return $this->settings->enabled($storeId);
    }

    /**
     * Whether publishers receive the clicks counted in this store.
     *
     * @param int $storeId
     * @return bool
     */
    public function shares(int $storeId): bool
    {
        return $this->counts($storeId) && $this->publishers !== [] && $this->settings->sendToLayer($storeId);
    }

    /**
     * Report a confirmed destination to the registered publishers.
     *
     * @param int $storeId
     * @param string $title
     * @param string $place
     * @param int $version
     * @return void
     */
    public function publish(int $storeId, string $title, string $place, int $version): void
    {
        foreach ($this->publishers as $publisher) {
            $publisher->publish($storeId, $title, $place, $version);
        }
    }
}
