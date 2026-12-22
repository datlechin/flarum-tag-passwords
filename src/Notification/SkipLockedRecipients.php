<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords\Notification;

use Datlechin\TagPasswords\LockedTags;
use Datlechin\TagPasswords\TagProtection;
use Flarum\Discussion\Discussion;
use Flarum\Notification\Blueprint\BlueprintInterface;
use Flarum\Post\Post;
use Flarum\Tags\Tag;
use Flarum\User\User;

/**
 * Notifications and emails can quote the post, so a reader who has not
 * unlocked the discussion does not get them.
 */
class SkipLockedRecipients
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    /**
     * @param  User[]  $recipients
     * @return User[]
     */
    public function __invoke(BlueprintInterface $blueprint, array $recipients): array
    {
        $subject = $blueprint->getSubject();

        $discussion = match (true) {
            $subject instanceof Post => $subject->discussion,
            $subject instanceof Discussion => $subject,
            default => null,
        };

        if (! $discussion || ! $discussion->tags->contains(fn (Tag $tag) => TagProtection::isProtected($tag))) {
            return $recipients;
        }

        return array_values(array_filter(
            $recipients,
            fn (User $user) => ! $this->locked->discussionIsLocked($user, $discussion)
        ));
    }
}
