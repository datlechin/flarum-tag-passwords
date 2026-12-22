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

use Flarum\Http\RequestUtil;
use Illuminate\Cache\RateLimiter;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Limits wrong tag passwords per user and per IP address, the same way core
 * limits failed logins.
 */
class UnlockThrottler
{
    protected const MAX_ATTEMPTS = 5;

    protected const DECAY_SECONDS = 60;

    protected const MAX_ATTEMPTS_PER_IP = 30;

    protected const IP_DECAY_SECONDS = 600;

    public function __construct(
        protected RateLimiter $limiter
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ?bool
    {
        if ($request->getAttribute('routeName') !== 'tags.unlock') {
            return null;
        }

        [$userKey, $ipKey] = $this->keys($request);

        if ($this->limiter->tooManyAttempts($userKey, static::MAX_ATTEMPTS)
            || $this->limiter->tooManyAttempts($ipKey, static::MAX_ATTEMPTS_PER_IP)) {
            return true;
        }

        return null;
    }

    public function recordFailure(ServerRequestInterface $request): void
    {
        [$userKey, $ipKey] = $this->keys($request);

        $this->limiter->hit($userKey, static::DECAY_SECONDS);
        $this->limiter->hit($ipKey, static::IP_DECAY_SECONDS);
    }

    /**
     * @return array{string, string}
     */
    protected function keys(ServerRequestInterface $request): array
    {
        $ip = $request->getAttribute('ipAddress');
        $ip = is_string($ip) ? $ip : '';
        $userId = (string) RequestUtil::getActor($request)->id;

        return [
            'tag-password-attempts:'.sha1($ip.'|'.$userId),
            'tag-password-attempts-ip:'.sha1($ip),
        ];
    }
}
