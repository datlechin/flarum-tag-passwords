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
use Flarum\Post\Post;
use Tobyz\JsonApiServer\Schema\Field\Field;
use Tobyz\JsonApiServer\Schema\Field\Relationship;

/**
 * Empties the content and hides the author of a post in a discussion the actor has not unlocked.
 */
class ProtectPostFields
{
    public function __construct(
        protected LockedTags $locked
    ) {
    }

    public function __invoke(Field $field): Field
    {
        $original = clone $field;

        if ($field instanceof Relationship) {
            return $field->visible(fn (Post $post, Context $context) => $original->isVisible($context) && (
                $context->getActor()->hasPermission(Permission::ShowAuthor->value)
                || ! $this->locked->postIsLocked($context->getActor(), $post)
            ));
        }

        return $field->get(fn (Post $post, Context $context) => $this->locked->postIsLocked($context->getActor(), $post)
            ? ''
            : $original->getValue($context));
    }
}
