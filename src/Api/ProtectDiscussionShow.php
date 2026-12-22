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
use Datlechin\TagPasswords\Permission;
use Flarum\Api\Context;
use Flarum\Api\Endpoint\Show;
use Flarum\Discussion\Discussion;

class ProtectDiscussionShow
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function __invoke(Show $endpoint): Show
    {
        $original = clone $endpoint;

        return $endpoint->visible(fn (Discussion $discussion, Context $context) => $original->isVisible($context) && (
            $context->getActor()->hasPermission(Permission::OpenDiscussion->value)
            || ! $this->locked->discussionIsLocked($context->getActor(), $discussion)
        ));
    }
}
