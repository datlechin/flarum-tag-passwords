<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords\Api;

use Datlechin\TagPasswords\LockedTags;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Discussion\Discussion;

class DiscussionResourceFields
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function __invoke(): array
    {
        return [
            Schema\Boolean::make('isUnlocked')
                ->get(fn (Discussion $discussion, Context $context) => ! $this->locked->discussionIsLocked($context->getActor(), $discussion)),
        ];
    }
}
