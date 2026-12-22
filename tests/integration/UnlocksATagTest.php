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
use Psr\Http\Message\ResponseInterface;

class UnlocksATagTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsProtectedTags;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum();
    }

    /**
     * @return array<string, mixed>
     */
    protected function tag(int $id, ?int $userId): array
    {
        return $this->get("/api/tags/$id", $userId)['data']['attributes'];
    }

    #[Test]
    public function the_right_password_unlocks_the_tag(): void
    {
        $this->assertFalse($this->tag(2, 2)['isUnlocked']);

        $response = $this->unlock(2, 2);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue(json_decode((string) $response->getBody(), true)['data']['attributes']['isUnlocked']);
        $this->assertTrue($this->tag(2, 2)['isUnlocked']);
        $this->assertFalse($this->tag(2, null)['isUnlocked']);
    }

    #[Test]
    public function a_wrong_password_is_rejected(): void
    {
        $response = $this->unlock(2, 2, 'hunter3');

        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringContainsString('incorrect', (string) $response->getBody());
        $this->assertFalse($this->tag(2, 2)['isUnlocked']);
    }

    #[Test]
    public function guests_have_to_log_in(): void
    {
        $this->assertSame(401, $this->unlock(2, null)->getStatusCode());
    }

    #[Test]
    public function wrong_passwords_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->assertSame(422, $this->unlock(2, 2, 'guess'.$i)->getStatusCode());
        }

        $this->assertSame(429, $this->unlock(2, 2)->getStatusCode());
        $this->assertFalse($this->tag(2, 2)['isUnlocked']);
    }

    #[Test]
    public function group_protected_tags_are_open_to_their_groups_only(): void
    {
        $this->assertTrue($this->tag(3, 3)['isUnlocked']);
        $this->assertFalse($this->tag(3, 2)['isUnlocked']);

        $this->assertSame(403, $this->unlock(3, 2)->getStatusCode());
    }

    #[Test]
    public function a_tag_with_a_password_and_groups_needs_both(): void
    {
        $this->database()->table('tags')->where('id', 3)->update(['password' => password_hash('hunter2', PASSWORD_BCRYPT)]);

        $this->assertSame(403, $this->unlock(3, 2)->getStatusCode());
        $this->assertFalse($this->tag(3, 3)['isUnlocked']);

        $this->assertSame(200, $this->unlock(3, 3)->getStatusCode());
        $this->assertTrue($this->tag(3, 3)['isUnlocked']);
    }

    #[Test]
    public function unlocking_an_open_tag_does_nothing(): void
    {
        $this->assertSame(200, $this->unlock(1, 2, 'anything')->getStatusCode());
        $this->assertSame(0, $this->database()->table('tag_user')->where('is_unlocked', true)->count());
    }

    #[Test]
    public function a_locked_tag_cannot_be_used_for_new_discussions(): void
    {
        $this->assertFalse($this->tag(2, 2)['canStartDiscussion']);

        $this->unlock(2, 2);

        $this->assertTrue($this->tag(2, 2)['canStartDiscussion']);
    }

    #[Test]
    public function a_locked_discussion_cannot_be_replied_to(): void
    {
        $this->assertSame(404, $this->reply(2)->getStatusCode());

        $this->unlock(2, 2);

        $this->assertSame(201, $this->reply(2)->getStatusCode());
    }

    #[Test]
    public function an_open_locked_discussion_cannot_be_replied_to(): void
    {
        $this->database()->table('group_permission')->insert(['group_id' => 3, 'permission' => Permission::OpenDiscussion->value]);

        $this->assertFalse($this->get('/api/discussions/2', 2)['data']['attributes']['canReply']);
        $this->assertSame(403, $this->reply(2)->getStatusCode());
    }

    protected function reply(int $discussionId): ResponseInterface
    {
        return $this->send($this->request('POST', '/api/posts', [
            'authenticatedAs' => 2,
            'json' => ['data' => [
                'attributes' => ['content' => 'Can I see it?'],
                'relationships' => ['discussion' => ['data' => ['type' => 'discussions', 'id' => (string) $discussionId]]],
            ]],
        ]));
    }
}
