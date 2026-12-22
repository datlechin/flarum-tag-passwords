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

use Datlechin\TagPasswords\LockedTags;
use Datlechin\TagPasswords\TagProtection;
use Flarum\Api\Context;
use Flarum\Api\Schema;
use Flarum\Group\Group;
use Flarum\Tags\Tag;
use Flarum\Tags\TagState;
use Illuminate\Contracts\Hashing\Hasher;

class TagResourceFields
{
    public function __construct(
        protected LockedTags $locked,
        protected Hasher $hasher
    ) {
    }

    public function __invoke(): array
    {
        $isAdmin = fn (Tag $tag, Context $context) => $context->getActor()->isAdmin();

        return [
            Schema\Boolean::make('isPasswordProtected')
                ->get(fn (Tag $tag) => TagProtection::hasPassword($tag)),
            Schema\Boolean::make('isGroupProtected')
                ->get(fn (Tag $tag) => TagProtection::hasGroups($tag)),
            Schema\Boolean::make('isUnlocked')
                ->get(fn (Tag $tag, Context $context) => ! $this->locked->isLocked($context->getActor(), $tag)),

            Schema\Str::make('password')
                ->visible(false)
                ->nullable()
                ->writable($isAdmin)
                ->set(function (Tag $tag, ?string $value) {
                    $tag->password = $value === null || $value === '' ? null : $this->hasher->make($value);

                    // A new password locks the tag again for everyone.
                    $tag->afterSave(function (Tag $tag) {
                        TagState::query()->where('tag_id', $tag->id)->update(['is_unlocked' => false]);
                    });
                }),
            Schema\Arr::make('protectedGroupIds')
                ->nullable()
                ->visible($isAdmin)
                ->writable($isAdmin)
                ->get(fn (Tag $tag) => TagProtection::groupIds($tag))
                ->set(function (Tag $tag, ?array $value) {
                    $ids = Group::query()
                        ->whereIn('id', array_filter($value ?? [], 'is_numeric'))
                        ->whereNotIn('id', [Group::GUEST_ID, Group::MEMBER_ID])
                        ->get(['id'])
                        ->map(fn (Group $group) => $group->id)
                        ->all();

                    $tag->protected_groups = TagProtection::storedGroups(array_values($ids));
                }),
        ];
    }
}
