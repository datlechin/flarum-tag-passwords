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

class SkipsLockedNotificationsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsProtectedTags;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum([Permission::ShowInDiscussionList]);

        $this->database()->table('discussions')->whereIn('id', [1, 2])->update(['user_id' => 2]);
    }

    protected function rename(int $discussionId, string $title): void
    {
        $response = $this->send($this->request('PATCH', "/api/discussions/$discussionId", [
            'authenticatedAs' => 1,
            'json' => ['data' => ['type' => 'discussions', 'id' => (string) $discussionId, 'attributes' => ['title' => $title]]],
        ]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
    }

    protected function notifications(int $discussionId): int
    {
        return $this->database()->table('notifications')
            ->where('user_id', 2)
            ->where('subject_id', $discussionId)
            ->count();
    }

    #[Test]
    public function a_reader_who_has_not_unlocked_the_discussion_is_not_notified(): void
    {
        $this->rename(1, 'Welcome, everyone');
        $this->rename(2, 'Launch moved to Friday');

        $this->assertSame(1, $this->notifications(1));
        $this->assertSame(0, $this->notifications(2));
    }

    #[Test]
    public function a_reader_who_unlocked_the_discussion_is_notified(): void
    {
        $this->unlock(2, 2);

        $this->rename(2, 'Launch moved to Friday');

        $this->assertSame(1, $this->notifications(2));
    }
}
