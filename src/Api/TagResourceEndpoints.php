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
use Datlechin\TagPasswords\UnlockThrottler;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Tags\Tag;
use Flarum\User\Exception\PermissionDeniedException;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Arr;

class TagResourceEndpoints
{
    public function __construct(
        protected LockedTags $locked,
        protected Hasher $hasher,
        protected UnlockThrottler $throttler,
        protected TranslatorInterface $translator
    ) {
    }

    public function __invoke(): array
    {
        return [
            Endpoint\Endpoint::make('unlock')
                ->route('POST', '/{id}/unlock')
                ->authenticated()
                ->action(fn (Context $context) => $this->unlock($context)),
        ];
    }

    protected function unlock(Context $context): Tag
    {
        /** @var Tag $tag */
        $tag = $context->model;
        $actor = $context->getActor();

        if (! $this->locked->isLocked($actor, $tag)) {
            return $tag;
        }

        if (TagProtection::hasGroups($tag) && array_intersect(TagProtection::groupIds($tag), $actor->groups->modelKeys()) === []) {
            throw new PermissionDeniedException;
        }

        $password = Arr::get($context->body() ?? [], 'data.attributes.password');

        if (! is_string($password) || ! $this->hasher->check($password, (string) $tag->password)) {
            $this->throttler->recordFailure($context->request);

            throw new ValidationException([
                'password' => $this->translator->trans('datlechin-tag-passwords.api.incorrect_password_message'),
            ]);
        }

        $state = $tag->stateFor($actor);
        $state->is_unlocked = true;
        $state->save();

        $this->locked->forget($actor);

        return $tag;
    }
}
