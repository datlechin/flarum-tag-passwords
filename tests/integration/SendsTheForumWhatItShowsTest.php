<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords\Tests\integration;

use Datlechin\TagPasswords\Permission;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class SendsTheForumWhatItShowsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsProtectedTags;

    #[Test]
    public function the_display_permissions_are_off_by_default(): void
    {
        $this->seedForum();

        $attributes = $this->get('/api', 2)['data']['attributes'];

        $this->assertFalse($attributes['showUnlockedTagIcon']);
        $this->assertFalse($attributes['showLockedTagsInSidebar']);
        $this->assertFalse($attributes['showLockedTagsOnTagsPage']);
        $this->assertFalse($attributes['canOpenLockedDiscussions']);
    }

    #[Test]
    public function the_display_permissions_follow_the_groups(): void
    {
        $this->seedForum([Permission::ShowUnlockedIcon, Permission::ShowInSidebar, Permission::ShowOnTagsPage, Permission::OpenDiscussion]);

        $attributes = $this->get('/api', 2)['data']['attributes'];

        $this->assertTrue($attributes['showUnlockedTagIcon']);
        $this->assertTrue($attributes['showLockedTagsInSidebar']);
        $this->assertTrue($attributes['showLockedTagsOnTagsPage']);
        $this->assertTrue($attributes['canOpenLockedDiscussions']);

        $this->assertFalse($this->get('/api', null)['data']['attributes']['showLockedTagsInSidebar']);
    }
}
