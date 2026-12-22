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

use Flarum\Api\Endpoint;
use Flarum\Api\Resource;
use Flarum\Discussion\Discussion;
use Flarum\Discussion\Search\DiscussionSearcher;
use Flarum\Extend;
use Flarum\Post\Filter\PostSearcher;
use Flarum\Search\Database\DatabaseSearchDriver;
use Flarum\Tags\Api\Resource\TagResource;
use Flarum\Tags\Tag;
use Flarum\Tags\TagState;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ServiceProvider())
        ->register(TagPasswordsServiceProvider::class),

    (new Extend\Model(Tag::class))
        ->cast('protected_groups', 'array'),

    (new Extend\Model(TagState::class))
        ->cast('is_unlocked', 'boolean'),

    (new Extend\ApiResource(TagResource::class))
        ->fields(Api\TagResourceFields::class)
        ->endpoints(Api\TagResourceEndpoints::class),

    (new Extend\ApiResource(Resource\DiscussionResource::class))
        ->fields(Api\DiscussionResourceFields::class)
        ->field(['title', 'slug', 'user', 'lastPostedUser'], Api\ProtectDiscussionFields::class)
        ->endpoint(Endpoint\Show::class, Api\ProtectDiscussionShow::class),

    (new Extend\ApiResource(Resource\PostResource::class))
        ->field(['content', 'contentHtml', 'user'], Api\ProtectPostFields::class),

    (new Extend\ApiResource(Resource\ForumResource::class))
        ->fields(Api\ForumResourceFields::class),

    (new Extend\ModelVisibility(Discussion::class))
        ->scope(Access\ScopeDiscussionVisibility::class),

    (new Extend\Policy())
        ->modelPolicy(Discussion::class, Access\DiscussionPolicy::class)
        ->modelPolicy(Tag::class, Access\TagPolicy::class),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addMutator(DiscussionSearcher::class, Search\HideLockedDiscussions::class)
        ->addMutator(PostSearcher::class, Search\HideLockedPosts::class),

    (new Extend\Notification())
        ->beforeSending(Notification\SkipLockedRecipients::class),

    (new Extend\ThrottleApi())
        ->set('tagPasswordAttempts', UnlockThrottler::class),
];
