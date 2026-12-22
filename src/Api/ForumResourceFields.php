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

use Datlechin\TagPasswords\Permission;
use Flarum\Api\Context;
use Flarum\Api\Schema;

class ForumResourceFields
{
    public function __invoke(): array
    {
        return [
            $this->permission('showUnlockedTagIcon', Permission::ShowUnlockedIcon),
            $this->permission('showLockedTagsInSidebar', Permission::ShowInSidebar),
            $this->permission('showLockedTagsOnTagsPage', Permission::ShowOnTagsPage),
            $this->permission('canOpenLockedDiscussions', Permission::OpenDiscussion),
        ];
    }

    protected function permission(string $name, Permission $permission): Schema\Boolean
    {
        return Schema\Boolean::make($name)
            ->get(fn (object $forum, Context $context) => $context->getActor()->hasPermission($permission->value));
    }
}
