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
use Datlechin\TagPasswords\Permission;
use Flarum\Api\Context;
use Flarum\Discussion\Discussion;
use Tobyz\JsonApiServer\Schema\Field\Field;
use Tobyz\JsonApiServer\Schema\Field\Relationship;

/**
 * Empties the title and hides the author of a discussion the actor has not unlocked.
 */
class ProtectDiscussionFields
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function __invoke(Field $field): Field
    {
        $original = clone $field;

        if ($field instanceof Relationship) {
            return $field->visible(fn (Discussion $discussion, Context $context) => $original->isVisible($context) && (
                $context->getActor()->hasPermission(Permission::ShowAuthor->value)
                || ! $this->locked->discussionIsLocked($context->getActor(), $discussion)
            ));
        }

        return $field->get(function (Discussion $discussion, Context $context) use ($original) {
            if (! $this->locked->discussionIsLocked($context->getActor(), $discussion)) {
                return $original->getValue($context);
            }

            return $original->name === 'slug' ? (string) $discussion->id : '';
        });
    }
}
