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

class HideLockedDiscussions
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function __invoke(DatabaseSearchState $state, SearchCriteria $criteria): void
    {
        $actor = $state->getActor();

        // A search match would tell what a locked discussion says.
        if (! $state->isFulltextSearch() && $actor->hasPermission(Permission::ShowInDiscussionList->value)) {
            return;
        }

        $query = $state->getQuery();

        $this->locked->hideLockedDiscussions($query, $actor, 'discussions.id');

        // Sticky discussions are added with a union.
        foreach ($query->getQuery()->unions ?? [] as $union) {
            $this->locked->hideLockedDiscussions($union['query'], $actor, 'discussions.id');
        }
    }
}
