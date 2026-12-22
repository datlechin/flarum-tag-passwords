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

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class HidesLockedDiscussionsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsProtectedTags;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum();
    }

    #[Test]
    public function locked_discussions_are_not_listed(): void
    {
        $this->assertSame(['1'], $this->ids($this->get('/api/discussions', 2)));
        $this->assertSame(['1'], $this->ids($this->get('/api/discussions', null)));
    }

    #[Test]
    public function a_locked_discussion_cannot_be_opened(): void
    {
        $response = $this->send($this->request('GET', '/api/discussions/2', ['authenticatedAs' => 2]));

        $this->assertSame(404, $response->getStatusCode());
    }

    #[Test]
    public function posts_in_locked_discussions_are_not_listed(): void
    {
        $this->assertSame(['1'], $this->ids($this->get('/api/posts', 2)));

        $response = $this->send($this->request('GET', '/api/posts/2', ['authenticatedAs' => 2]));
        $this->assertSame(404, $response->getStatusCode());
    }

    #[Test]
    public function search_does_not_match_locked_discussions(): void
    {
        $this->assertSame([], $this->ids($this->get('/api/discussions', 2, ['filter' => ['q' => 'swordfish']])));
        $this->assertSame([], $this->ids($this->get('/api/posts', 2, ['filter' => ['q' => 'swordfish']])));
    }

    #[Test]
    public function unlocking_the_tag_shows_its_discussions(): void
    {
        $this->assertSame(200, $this->unlock(2, 2)->getStatusCode());

        $this->assertSame(['2', '1'], $this->ids($this->get('/api/discussions', 2)));

        $discussion = $this->get('/api/discussions/2', 2);
        $this->assertSame('Launch plans', $discussion['data']['attributes']['title']);
        $this->assertTrue($discussion['data']['attributes']['isUnlocked']);
    }

    #[Test]
    public function members_of_the_protected_groups_see_its_discussions(): void
    {
        $this->assertSame(['3', '1'], $this->ids($this->get('/api/discussions', 3)));
    }

    #[Test]
    public function admins_see_every_discussion(): void
    {
        $this->assertSame(['3', '2', '1'], $this->ids($this->get('/api/discussions', 1)));
    }
}
