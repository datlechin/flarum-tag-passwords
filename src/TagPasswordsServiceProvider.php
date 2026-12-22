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

use Flarum\Foundation\AbstractServiceProvider;

class TagPasswordsServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(LockedTags::class);
    }
}
