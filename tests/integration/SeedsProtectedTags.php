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
use Flarum\Discussion\Discussion;
use Flarum\Group\Group;
use Flarum\Post\Post;
use Flarum\Tags\Tag;
use Flarum\User\User;
use Psr\Http\Message\ResponseInterface;

/**
 * Tag 1 is open, tag 2 needs the password "hunter2" and tag 3 is for
 * moderators. User 2 is a member and user 3 a moderator.
 */
trait SeedsProtectedTags
{
    /**
     * @param  Permission[]  $memberPermissions
     */
    protected function seedForum(array $memberPermissions = []): void
    {
        $this->extension('flarum-tags', 'datlechin-tag-passwords');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'moderator', 'email' => 'moderator@machine.local', 'is_email_confirmed' => 1],
            ],
            'group_user' => [
                ['user_id' => 3, 'group_id' => Group::MODERATOR_ID],
            ],
            'group_permission' => array_map(
                fn (Permission $permission) => ['group_id' => Group::MEMBER_ID, 'permission' => $permission->value],
                $memberPermissions
            ),
            Tag::class => [
                ['id' => 1, 'name' => 'General', 'slug' => 'general', 'position' => 0],
                ['id' => 2, 'name' => 'Secret', 'slug' => 'secret', 'position' => 1, 'password' => password_hash('hunter2', PASSWORD_BCRYPT)],
                ['id' => 3, 'name' => 'Staff', 'slug' => 'staff', 'position' => 2, 'protected_groups' => '[{"id":4}]'],
            ],
            Discussion::class => [
                $this->discussion(1, 'Welcome to the forum'),
                $this->discussion(2, 'Launch plans'),
                $this->discussion(3, 'Moderation notes'),
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'number' => 1, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>Hello everyone</p></t>'],
                ['id' => 2, 'discussion_id' => 2, 'number' => 1, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>The launch code is swordfish</p></t>'],
                ['id' => 3, 'discussion_id' => 3, 'number' => 1, 'user_id' => 1, 'type' => 'comment', 'content' => '<t><p>Ban the spammer</p></t>'],
            ],
            'discussion_tag' => [
                ['discussion_id' => 1, 'tag_id' => 1],
                ['discussion_id' => 2, 'tag_id' => 2],
                ['discussion_id' => 3, 'tag_id' => 3],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function discussion(int $id, string $title): array
    {
        return [
            'id' => $id,
            'title' => $title,
            'user_id' => 1,
            'first_post_id' => $id,
            'last_post_id' => $id,
            'last_posted_user_id' => 1,
            'comment_count' => 1,
            'last_post_number' => 1,
            'created_at' => '2026-01-0'.$id.' 00:00:00',
            'last_posted_at' => '2026-01-0'.$id.' 00:00:00',
        ];
    }

    protected function unlock(int $tagId, ?int $userId, string $password = 'hunter2'): ResponseInterface
    {
        $request = $this->request('POST', "/api/tags/$tagId/unlock", array_filter([
            'authenticatedAs' => $userId,
            'json' => ['data' => ['attributes' => ['password' => $password]]],
        ]));

        return $this->send($request->withAttribute('bypassCsrfToken', true));
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    protected function get(string $path, ?int $userId, array $query = []): array
    {
        $response = $this->send($this->request('GET', $path, array_filter(['authenticatedAs' => $userId]))->withQueryParams($query));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true);
    }

    /**
     * @param  array<string, mixed>  $document
     * @return list<string>
     */
    protected function ids(array $document): array
    {
        return array_map(fn (array $resource) => $resource['id'], $document['data']);
    }
}
