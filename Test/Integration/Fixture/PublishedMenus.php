<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Test\Integration\Fixture;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuDesignReaderInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionEditingInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuFactoryInterface;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;
use Magento\TestFramework\Helper\Bootstrap;

/**
 * Menus created, filled and published through the engine's contracts, as an admin would, and the services a test
 * of the storefront reads them through
 *
 * Publishing writes the menu for each store view it serves; a header menu takes the header of those store views.
 */
class PublishedMenus
{
    public const STORE_VIEW = 1;
    private const ACTOR = 'admin';

    /**
     * Publish a menu in the header of the default store view
     *
     * @param string $name
     * @param list<array<string, mixed>> $items The bar's items, as the stored tree holds them
     * @param array{trigger?: string, from?: array<string, string>, submenus?: string, bottomBar?: bool,
     *     accent?: string} $design
     *        The choices of the menu's Design that differ from a new menu's
     * @return MenuInterface
     */
    public static function inHeader(string $name, array $items, array $design = []): MenuInterface
    {
        return self::published($name, MenuInterface::PLACE_HEADER, $items, $design);
    }

    /**
     * Publish a menu that is printed only where a widget or a layout block names it
     *
     * @param string $name
     * @param list<array<string, mixed>> $items The bar's items, as the stored tree holds them
     * @param array{trigger?: string, from?: array<string, string>, submenus?: string, bottomBar?: bool,
     *     accent?: string} $design
     *        The choices of the menu's Design that differ from a new menu's
     * @return MenuInterface
     */
    public static function byHand(string $name, array $items, array $design = []): MenuInterface
    {
        return self::published($name, MenuInterface::PLACE_MANUAL, $items, $design);
    }

    /**
     * An item of the bar with a title of its own
     *
     * @param string $id
     * @param string $title
     * @param array<string, mixed>|null $link Null for an item that links nowhere
     * @param array<string, mixed>|null $rule Null for an item every visit is shown
     * @return array<string, mixed>
     */
    public static function item(string $id, string $title, ?array $link = null, ?array $rule = null): array
    {
        return ['id' => $id, 'k' => 'item', 't' => ['*' => $title], 'link' => $link ?? ['k' => 'none']]
            + ($rule === null ? [] : ['cond' => $rule]);
    }

    /**
     * An item with more of the fields the stored tree gives an item
     *
     * @param array<string, mixed> $item
     * @param array<string, mixed> $fields Such as `badge`, `hl` or `hide`, as the stored tree holds them
     * @return array<string, mixed>
     */
    public static function with(array $item, array $fields): array
    {
        return $fields + $item;
    }

    /**
     * An item whose submenu is a dropdown of these items
     *
     * @param array<string, mixed> $item
     * @param list<array<string, mixed>> $children
     * @return array<string, mixed>
     */
    public static function dropdown(array $item, array $children): array
    {
        return ['sub' => 'drop', 'kids' => $children] + $item;
    }

    /**
     * An item whose submenu is a panel of one column holding a links block of one link
     *
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    public static function panel(array $item): array
    {
        $id = is_string($item['id'] ?? null) ? $item['id'] : 'item';
        $link = ['id' => 'l_' . $id, 'k' => 'link', 't' => ['*' => 'Inside ' . $id], 'link' => self::toAddress('/x')];
        $block = ['id' => 'b_' . $id, 'k' => 'links', 'kids' => [$link]];

        return ['sub' => 'mega', 'kids' => [['id' => 'c_' . $id, 'k' => 'col', 'w' => 12, 'kids' => [$block]]]]
            + $item;
    }

    /**
     * An item whose submenu is a panel of these columns
     *
     * @param array<string, mixed> $item
     * @param list<array<string, mixed>> $columns
     * @param bool $fullWidth Whether the panel is as wide as the page
     * @return array<string, mixed>
     */
    public static function mega(array $item, array $columns, bool $fullWidth = false): array
    {
        return ['sub' => 'mega', 'kids' => $columns] + ($fullWidth ? ['w' => 'full'] : []) + $item;
    }

    /**
     * An item whose submenu is a tab for each subcategory of a category that has something to buy, each tab
     * holding these columns
     *
     * @param array<string, mixed> $item
     * @param int $categoryId
     * @param list<array<string, mixed>> $columns
     * @return array<string, mixed>
     */
    public static function tabs(array $item, int $categoryId, array $columns): array
    {
        return ['sub' => 'tabs', 'src' => self::toCategory($categoryId), 'kids' => $columns] + $item;
    }

    /**
     * A column of a panel
     *
     * @param string $id
     * @param int $width Twelfths of the panel
     * @param list<array<string, mixed>> $blocks
     * @param array<string, mixed> $fields Such as `bw` or `hide`, as the stored tree holds them
     * @return array<string, mixed>
     */
    public static function column(string $id, int $width, array $blocks, array $fields = []): array
    {
        return ['id' => $id, 'k' => 'col', 'w' => $width] + $fields + ['kids' => $blocks];
    }

    /**
     * A block of a kind with its fields
     *
     * @param string $id
     * @param string $kind
     * @param array<string, mixed> $fields As the stored tree holds them; a heading is `t`
     * @return array<string, mixed>
     */
    public static function block(string $id, string $kind, array $fields = []): array
    {
        return ['id' => $id, 'k' => $kind] + $fields;
    }

    /**
     * A links block of these links
     *
     * @param string $id
     * @param string $heading '' for none
     * @param list<array<string, mixed>> $links Each made by `link()`
     * @return array<string, mixed>
     */
    public static function links(string $id, string $heading, array $links): array
    {
        return self::block($id, 'links', ($heading === '' ? [] : ['t' => ['*' => $heading]]) + ['kids' => $links]);
    }

    /**
     * A link of a links block
     *
     * @param string $id
     * @param string $title
     * @param array<string, mixed> $link
     * @return array<string, mixed>
     */
    public static function link(string $id, string $title, array $link): array
    {
        return ['id' => $id, 'k' => 'link', 't' => ['*' => $title], 'link' => $link];
    }

    /**
     * A link to an address a person typed
     *
     * @param string $address
     * @return array<string, mixed>
     */
    public static function toAddress(string $address): array
    {
        return ['k' => 'url', 'u' => $address];
    }

    /**
     * A link to a category
     *
     * @param int $categoryId
     * @return array<string, mixed>
     */
    public static function toCategory(int $categoryId): array
    {
        return ['k' => 'cat', 'id' => $categoryId];
    }

    /**
     * A display rule of one condition
     *
     * @param string $fact
     * @param string $operator
     * @param string $value
     * @return array<string, mixed>
     */
    public static function rule(string $fact, string $operator, string $value): array
    {
        return [
            'type' => 'mega_menu/combine',
            'aggregator' => 'all',
            'conditions' => [['type' => $fact, 'attribute' => null, 'operator' => $operator, 'value' => $value]],
        ];
    }

    /**
     * Make the written menus' provider forget what it read, as a new request starts without it
     *
     * @return void
     */
    public static function newRequest(): void
    {
        $provider = self::get(WrittenMenuProviderInterface::class);
        if ($provider instanceof ResetAfterRequestInterface) {
            $provider->_resetState();
        }
    }

    /**
     * Get the menus' cache tags
     *
     * @return MenuCacheTagsInterface
     */
    public static function tags(): MenuCacheTagsInterface
    {
        return self::get(MenuCacheTagsInterface::class);
    }

    /**
     * The shared instance of a type, checked to be of it
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public static function get(string $type): object
    {
        $object = Bootstrap::getObjectManager()->get($type);
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }

    /**
     * A new instance of a type, checked to be of it
     *
     * @template T of object
     * @param class-string<T> $type
     * @param array<string, mixed> $arguments
     * @return T
     */
    public static function create(string $type, array $arguments = []): object
    {
        $object = Bootstrap::getObjectManager()->create($type, $arguments);
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }

    /**
     * @param string $name
     * @param string $place
     * @param list<array<string, mixed>> $items
     * @param array{trigger?: string, from?: array<string, string>, submenus?: string, bottomBar?: bool,
     *     accent?: string} $design
     * @return MenuInterface
     */
    private static function published(string $name, string $place, array $items, array $design = []): MenuInterface
    {
        $parser = self::get(TreeParserInterface::class);
        $designed = self::designed($design);
        $menuId = self::get(MenuCreationInterface::class)->insert(
            self::get(MenuCode::class)->fromName($name),
            $name,
            $place,
            [self::STORE_VIEW],
            $designed,
            $parser->parse((string)json_encode(['v' => 1, 'kids' => []])),
            self::ACTOR
        );
        $menu = self::get(MenuRepositoryInterface::class)->get($menuId);
        $tree = $parser->parse((string)json_encode(['v' => 1, 'kids' => $items]));
        self::get(VersionEditingInterface::class)->saveDraft(
            $menuId,
            self::get(DraftContentFactoryInterface::class)->create($tree, $designed),
            self::ACTOR
        );
        self::get(PublishingInterface::class)->publish($menuId, self::ACTOR);

        return $menu;
    }

    /**
     * The Design a menu is created with: a new menu's, with the choices given in place of its own
     *
     * @param array{trigger?: string, from?: array<string, string>, submenus?: string, bottomBar?: bool,
     *     accent?: string} $changes
     * @return MenuDesignInterface
     */
    private static function designed(array $changes): MenuDesignInterface
    {
        $design = self::get(MenuDesignReaderInterface::class)->defaults();
        if ($changes === []) {
            return $design;
        }

        return self::get(MenuFactoryInterface::class)->design(
            $design->getAlign(),
            $design->isUppercase(),
            $changes['from'] ?? [],
            $changes['trigger'] ?? $design->getTrigger(),
            $design->getAnimation(),
            $design->getMobile(),
            $design->getPictures(),
            $changes['submenus'] ?? $design->getSubmenus(),
            $changes['accent'] ?? $design->getAccent(),
            $changes['bottomBar'] ?? $design->hasBottomBar()
        );
    }
}
