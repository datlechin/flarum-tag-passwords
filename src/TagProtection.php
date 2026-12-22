<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords;

use Flarum\Tags\Tag;

final class TagProtection
{
    public static function hasPassword(Tag $tag): bool
    {
        return is_string($tag->password) && $tag->password !== '';
    }

    public static function hasGroups(Tag $tag): bool
    {
        return self::groupIds($tag) !== [];
    }

    public static function isProtected(Tag $tag): bool
    {
        return self::hasPassword($tag) || self::hasGroups($tag);
    }

    /**
     * @return list<int>
     */
    public static function groupIds(Tag $tag): array
    {
        $groups = $tag->protected_groups;

        if (! is_array($groups)) {
            return [];
        }

        $ids = [];

        // Stored as [{"id": 4}] since 0.2.0.
        foreach ($groups as $group) {
            $id = is_array($group) ? ($group['id'] ?? null) : $group;

            if (is_numeric($id)) {
                $ids[] = (int) $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<int>  $ids
     * @return list<array{id: int}>|null
     */
    public static function storedGroups(array $ids): ?array
    {
        return $ids === [] ? null : array_map(fn (int $id) => ['id' => $id], $ids);
    }
}
