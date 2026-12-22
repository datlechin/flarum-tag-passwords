<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords\Search;

use Datlechin\TagPasswords\LockedTags;
use Datlechin\TagPasswords\Permission;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchCriteria;

class HideLockedPosts
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function __invoke(DatabaseSearchState $state, SearchCriteria $criteria): void
    {
        $actor = $state->getActor();

        if (! $state->isFulltextSearch() && $actor->hasPermission(Permission::ShowInPostList->value)) {
            return;
        }

        $this->locked->hideLockedDiscussions($state->getQuery(), $actor, 'posts.discussion_id');
    }
}
