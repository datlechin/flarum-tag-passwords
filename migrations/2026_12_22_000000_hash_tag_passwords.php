<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Database\Schema\Builder;

// Up to 2.0.0-beta.1, passwords were stored as plain text.
return [
    'up' => function (Builder $schema) {
        $hasher = resolve(Hasher::class);
        $db = $schema->getConnection();

        $tags = $db->table('tags')->whereNotNull('password')->where('password', '!=', '')->get(['id', 'password']);

        foreach ($tags as $tag) {
            if (password_get_info($tag->password)['algo'] === null) {
                $db->table('tags')->where('id', $tag->id)->update(['password' => $hasher->make($tag->password)]);
            }
        }

        $db->table('tags')->where('password', '')->update(['password' => null]);
    },
    'down' => function (Builder $schema) {
        // Hashed passwords cannot be restored.
    },
];
