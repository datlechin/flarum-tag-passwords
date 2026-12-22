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
use Flarum\Discussion\Discussion;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;

class DiscussionPolicy extends AbstractPolicy
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function reply(User $actor, Discussion $discussion): ?string
    {
        return $this->locked->discussionIsLocked($actor, $discussion) ? $this->deny() : null;
    }
}
