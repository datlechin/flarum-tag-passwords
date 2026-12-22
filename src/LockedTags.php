<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords;

use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Tags\Tag;
use Flarum\Tags\TagState;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use WeakMap;

/**
 * The protected tags an actor has not unlocked, and the discussions in them.
 */
class LockedTags
{
    /** @var WeakMap<User, list<int>> */
    private WeakMap $tagIds;

    /** @var WeakMap<User, array<int, bool>> */
    private WeakMap $discussions;

    public function __construct(
        protected ConnectionInterface $db
    ) {
        $this->tagIds = new WeakMap;
        $this->discussions = new WeakMap;
    }

    /**
     * @return list<int>
     */
    public function ids(User $actor): array
    {
        return $this->tagIds[$actor] ??= $this->find($actor);
    }

    public function isLocked(User $actor, Tag $tag): bool
    {
        return in_array($tag->id, $this->ids($actor), true);
    }

    public function discussionIsLocked(User $actor, Discussion $discussion): bool
    {
        if ($this->ids($actor) === []) {
            return false;
        }

        if ($discussion->relationLoaded('tags')) {
            /** @var list<int> $tagIds */
            $tagIds = $discussion->tags->modelKeys();

            return array_intersect($tagIds, $this->ids($actor)) !== [];
        }

        return $this->discussionIdIsLocked($actor, $discussion->id);
    }

    public function postIsLocked(User $actor, Post $post): bool
    {
        if ($this->ids($actor) === []) {
            return false;
        }

        if ($post->relationLoaded('discussion') && $post->discussion) {
            return $this->discussionIsLocked($actor, $post->discussion);
        }

        return $this->discussionIdIsLocked($actor, $post->discussion_id);
    }

    /**
     * @param  Builder<covariant \Flarum\Database\AbstractModel>|QueryBuilder  $query
     */
    public function hideLockedDiscussions(Builder|QueryBuilder $query, User $actor, string $column): void
    {
        $ids = $this->ids($actor);

        if ($ids === []) {
            return;
        }

        $query->whereNotIn($column, function (QueryBuilder $query) use ($ids) {
            $query->select('discussion_id')->from('discussion_tag')->whereIn('tag_id', $ids);
        });
    }

    public function forget(User $actor): void
    {
        unset($this->tagIds[$actor], $this->discussions[$actor]);
    }

    protected function discussionIdIsLocked(User $actor, int $discussionId): bool
    {
        $known = $this->discussions[$actor] ?? [];

        if (! isset($known[$discussionId])) {
            $known[$discussionId] = $this->db->table('discussion_tag')
                ->where('discussion_id', $discussionId)
                ->whereIn('tag_id', $this->ids($actor))
                ->exists();

            $this->discussions[$actor] = $known;
        }

        return $known[$discussionId];
    }

    /**
     * @return list<int>
     */
    protected function find(User $actor): array
    {
        if ($actor->isAdmin()) {
            return [];
        }

        $tags = Tag::query()
            ->where(fn (Builder $query) => $query->whereNotNull('password')->orWhereNotNull('protected_groups'))
            ->get(['id', 'password', 'protected_groups'])
            ->filter(fn (Tag $tag) => TagProtection::isProtected($tag));

        if ($tags->isEmpty()) {
            return [];
        }

        $unlocked = $actor->isGuest() ? [] : TagState::query()
            ->where('user_id', $actor->id)
            ->where('is_unlocked', true)
            ->get(['tag_id'])
            ->map(fn (TagState $state) => $state->tag_id)
            ->all();

        $groupIds = $actor->groups->modelKeys();

        $locked = $tags->filter(function (Tag $tag) use ($unlocked, $groupIds) {
            if (TagProtection::hasPassword($tag) && ! in_array($tag->id, $unlocked, true)) {
                return true;
            }

            return TagProtection::hasGroups($tag) && array_intersect(TagProtection::groupIds($tag), $groupIds) === [];
        });

        return array_values($locked->map(fn (Tag $tag) => $tag->id)->all());
    }
}
