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
use Datlechin\TagPasswords\Permission;
use Flarum\Discussion\Discussion;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Hides locked discussions from everything, unless the actor may see them
 * somewhere. The API then decides where, and hides their content.
 */
class ScopeDiscussionVisibility
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    /**
     * @param  Builder<Discussion>  $query
     */
    public function __invoke(User $actor, Builder $query): void
    {
        foreach ([Permission::ShowInDiscussionList, Permission::ShowInPostList, Permission::OpenDiscussion] as $permission) {
            if ($actor->hasPermission($permission->value)) {
                return;
            }
        }

        $this->locked->hideLockedDiscussions($query, $actor, 'discussions.id');
    }
}
