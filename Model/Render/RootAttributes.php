<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenuFrontend\Model\Render;

/**
 * Which of the attributes a script adapter asks for may be printed on the menu's `nav`
 *
 * A name is printed as it is, so only a plain attribute name passes: letters, digits, `-`, `:`, `.` and `@` (the
 * characters script libraries use in attribute names), nothing that could end the name or start another attribute.
 * A name the menu prints on its `nav` itself, and every name of the menu's own `data-mm` attributes, which the
 * menu's script reads and sets, is refused whatever its letter case: a second copy would be ignored by the browser
 * or would change what the script reads. Values are passed on as given; the template escapes them.
 */
class RootAttributes
{
    private const PLAIN_NAME = '/^[A-Za-z0-9:.@-]+$/';
    private const MENUS_OWN = ['class', 'aria-label', 'data-mm'];
    private const MENUS_NAMESPACE = 'data-mm-';

    /**
     * Get the attributes that may be printed, in the order they were asked for
     *
     * @param array<string,string> $declared Attribute name → value, as the adapter asks for them
     * @return array<string, string>
     */
    public function allowed(array $declared): array
    {
        $allowed = [];
        foreach ($declared as $name => $value) {
            $name = (string)$name;
            if ($this->isAllowed($name)) {
                $allowed[$name] = $value;
            }
        }

        return $allowed;
    }

    /**
     * Whether a name is plain and none of the menu's own
     *
     * @param string $name
     * @return bool
     */
    private function isAllowed(string $name): bool
    {
        $lower = strtolower($name);

        return preg_match(self::PLAIN_NAME, $name) === 1
            && !in_array($lower, self::MENUS_OWN, true)
            && !str_starts_with($lower, self::MENUS_NAMESPACE);
    }
}
