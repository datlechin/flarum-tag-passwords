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

use Flarum\Group\Group;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class ProtectsATagTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsProtectedTags;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function save(int $tagId, array $attributes, int $userId = 1): ResponseInterface
    {
        return $this->send($this->request('PATCH', "/api/tags/$tagId", [
            'authenticatedAs' => $userId,
            'json' => ['data' => ['type' => 'tags', 'id' => (string) $tagId, 'attributes' => $attributes]],
        ]));
    }

    protected function storedPassword(int $tagId): ?string
    {
        return $this->database()->table('tags')->where('id', $tagId)->value('password');
    }

    #[Test]
    public function an_admin_sets_a_password(): void
    {
        $response = $this->save(1, ['password' => 'opensesame']);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        $body = (string) $response->getBody();
        $this->assertTrue(json_decode($body, true)['data']['attributes']['isPasswordProtected']);
        $this->assertStringNotContainsString('opensesame', $body);
        $this->assertStringNotContainsString('"password"', $body);

        $this->assertNotSame('opensesame', $this->storedPassword(1));
        $this->assertTrue(password_verify('opensesame', (string) $this->storedPassword(1)));

        $this->assertSame(422, $this->unlock(1, 2, 'hunter2')->getStatusCode());
        $this->assertSame(200, $this->unlock(1, 2, 'opensesame')->getStatusCode());
    }

    #[Test]
    public function an_admin_removes_the_password(): void
    {
        $this->save(2, ['password' => null]);

        $this->assertNull($this->storedPassword(2));
        $this->assertSame(['2', '1'], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function a_new_password_locks_the_tag_again(): void
    {
        $this->unlock(2, 2);
        $this->assertSame(['2', '1'], $this->ids($this->get('/api/discussions', 2)));

        $this->save(2, ['password' => 'correct horse']);

        $this->assertSame(['1'], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function saving_other_fields_keeps_the_password(): void
    {
        $before = $this->storedPassword(2);
        $this->unlock(2, 2);

        $this->save(2, ['name' => 'Top secret']);

        $this->assertSame($before, $this->storedPassword(2));
        $this->assertSame(['2', '1'], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function an_admin_restricts_a_tag_to_groups(): void
    {
        $response = $this->save(1, ['protectedGroupIds' => [Group::MODERATOR_ID, Group::MEMBER_ID, Group::GUEST_ID, 99]]);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame([Group::MODERATOR_ID], json_decode((string) $response->getBody(), true)['data']['attributes']['protectedGroupIds']);
        $this->assertSame('[{"id":4}]', $this->database()->table('tags')->where('id', 1)->value('protected_groups'));

        $this->assertSame(['3', '1'], $this->ids($this->get('/api/discussions', 3)));
        $this->assertSame([], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function an_admin_lifts_the_group_restriction(): void
    {
        $this->save(3, ['protectedGroupIds' => []]);

        $this->assertNull($this->database()->table('tags')->where('id', 3)->value('protected_groups'));
        $this->assertSame(['3', '1'], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function only_admins_see_the_protected_groups(): void
    {
        $this->assertSame([Group::MODERATOR_ID], $this->get('/api/tags/3', 1)['data']['attributes']['protectedGroupIds']);

        $attributes = $this->get('/api/tags/3', 3)['data']['attributes'];
        $this->assertArrayNotHasKey('protectedGroupIds', $attributes);
        $this->assertTrue($attributes['isGroupProtected']);
        $this->assertFalse($attributes['isPasswordProtected']);
    }

    #[Test]
    public function the_password_is_never_sent(): void
    {
        foreach ([1, 2, null] as $userId) {
            $body = json_encode($this->get('/api/tags', $userId));

            $this->assertStringNotContainsString('$2y$', $body);
            $this->assertStringNotContainsString('"password"', $body);
        }
    }
}
