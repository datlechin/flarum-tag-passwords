<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords\Access;

use Datlechin\TagPasswords\LockedTags;
use Flarum\Tags\Tag;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;

class TagPolicy extends AbstractPolicy
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function startDiscussion(User $actor, Tag $tag): ?string
    {
        return $this->locked->isLocked($actor, $tag) ? $this->deny() : null;
    }
}
