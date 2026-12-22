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

class RedactsLockedDiscussionsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsProtectedTags;

    /**
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    protected function resource(array $document, string $type, string $id): array
    {
        foreach ([...(array_is_list($document['data']) ? $document['data'] : [$document['data']]), ...($document['included'] ?? [])] as $resource) {
            if ($resource['type'] === $type && $resource['id'] === $id) {
                return $resource;
            }
        }

        $this->fail("No $type $id in the document.");
    }

    #[Test]
    public function the_discussion_list_shows_locked_discussions_without_their_title(): void
    {
        $this->seedForum([Permission::ShowInDiscussionList]);

        $document = $this->get('/api/discussions', 2, ['include' => 'user,lastPostedUser,firstPost,lastPost,tags']);
        $this->assertSame(['3', '2', '1'], $this->ids($document));

        $discussion = $this->resource($document, 'discussions', '2');
        $this->assertSame('', $discussion['attributes']['title']);
        $this->assertSame('2', $discussion['attributes']['slug']);
        $this->assertFalse($discussion['attributes']['isUnlocked']);
        $this->assertArrayNotHasKey('user', $discussion['relationships']);
        $this->assertArrayNotHasKey('lastPostedUser', $discussion['relationships']);
        $this->assertSame([['type' => 'tags', 'id' => '2']], $discussion['relationships']['tags']['data']);
        $this->assertSame('', $this->resource($document, 'posts', '2')['attributes']['contentHtml']);

        $this->assertSame('Welcome to the forum', $this->resource($document, 'discussions', '1')['attributes']['title']);

        $body = json_encode($document);
        $this->assertStringNotContainsString('Launch plans', $body);
        $this->assertStringNotContainsString('swordfish', $body);
        $this->assertStringNotContainsString('$2y$', $body);
    }

    #[Test]
    public function search_does_not_match_locked_discussions_even_when_they_are_listed(): void
    {
        $this->seedForum([Permission::ShowInDiscussionList, Permission::ShowInPostList]);

        $this->assertSame([], $this->ids($this->get('/api/discussions', 2, ['filter' => ['q' => 'swordfish']])));
        $this->assertSame([], $this->ids($this->get('/api/posts', 2, ['filter' => ['q' => 'swordfish']])));
    }

    #[Test]
    public function the_author_is_shown_with_its_permission(): void
    {
        $this->seedForum([Permission::ShowInDiscussionList, Permission::ShowAuthor]);

        $document = $this->get('/api/discussions', 2);

        $this->assertSame(['type' => 'users', 'id' => '1'], $this->resource($document, 'discussions', '2')['relationships']['user']['data']);
    }

    #[Test]
    public function a_listed_discussion_cannot_be_opened_without_its_permission(): void
    {
        $this->seedForum([Permission::ShowInDiscussionList]);

        $response = $this->send($this->request('GET', '/api/discussions/2', ['authenticatedAs' => 2]));

        $this->assertSame(403, $response->getStatusCode());
    }

    #[Test]
    public function the_discussion_page_shows_a_locked_discussion_without_its_content(): void
    {
        $this->seedForum([Permission::OpenDiscussion]);

        $document = $this->get('/api/discussions/2', 2);

        $this->assertSame('', $document['data']['attributes']['title']);
        $this->assertFalse($document['data']['attributes']['isUnlocked']);
        $this->assertSame('', $this->resource($document, 'posts', '2')['attributes']['contentHtml']);
        $this->assertStringNotContainsString('swordfish', json_encode($document));

        // Not listed without the list permission.
        $this->assertSame(['1'], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function the_post_list_shows_locked_posts_without_their_content(): void
    {
        $this->seedForum([Permission::ShowInPostList]);

        $document = $this->get('/api/posts', 2, ['filter' => ['author' => 'admin'], 'include' => 'discussion']);

        $this->assertSame(['1', '2', '3'], $this->ids($document));
        $this->assertSame('', $this->resource($document, 'posts', '2')['attributes']['contentHtml']);
        $this->assertSame('', $this->resource($document, 'discussions', '2')['attributes']['title']);
        $this->assertStringNotContainsString('swordfish', json_encode($document));

        $this->assertSame(['1'], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function the_last_discussion_of_a_tag_has_no_title(): void
    {
        $this->seedForum([Permission::ShowInDiscussionList]);
        $this->database()->table('tags')->where('id', 2)->update(['last_posted_discussion_id' => 2]);

        $document = $this->get('/api/tags', 2, ['include' => 'lastPostedDiscussion']);

        $this->assertSame('', $this->resource($document, 'discussions', '2')['attributes']['title']);
    }

    #[Test]
    public function unlocked_discussions_keep_their_content(): void
    {
        $this->seedForum([Permission::ShowInDiscussionList]);
        $this->unlock(2, 2);

        $document = $this->get('/api/discussions', 2, ['include' => 'firstPost']);

        $this->assertSame('Launch plans', $this->resource($document, 'discussions', '2')['attributes']['title']);
        $this->assertStringContainsString('swordfish', $this->resource($document, 'posts', '2')['attributes']['contentHtml']);
    }
}
