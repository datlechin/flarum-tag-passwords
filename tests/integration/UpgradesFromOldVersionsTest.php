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

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use PHPUnit\Framework\Attributes\Test;

class UpgradesFromOldVersionsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use SeedsProtectedTags;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedForum();
    }

    protected function migrate(): void
    {
        $migration = require __DIR__.'/../../migrations/2026_12_22_000000_hash_tag_passwords.php';

        $migration['up']($this->database()->getSchemaBuilder());
    }

    #[Test]
    public function plain_text_passwords_are_hashed_and_keep_working(): void
    {
        $this->database()->table('tags')->where('id', 2)->update(['password' => 'hunter2']);
        $this->database()->table('tags')->where('id', 1)->update(['password' => '']);

        $this->migrate();

        $stored = (string) $this->database()->table('tags')->where('id', 2)->value('password');
        $this->assertNotSame('hunter2', $stored);
        $this->assertTrue(password_verify('hunter2', $stored));
        $this->assertNull($this->database()->table('tags')->where('id', 1)->value('password'));

        $this->assertSame(200, $this->unlock(2, 2)->getStatusCode());
    }

    #[Test]
    public function hashed_passwords_are_left_alone(): void
    {
        $before = $this->database()->table('tags')->where('id', 2)->value('password');

        $this->migrate();

        $this->assertSame($before, $this->database()->table('tags')->where('id', 2)->value('password'));
    }

    #[Test]
    public function readers_who_unlocked_a_tag_before_stay_unlocked(): void
    {
        $this->database()->table('tag_user')->insert(['tag_id' => 2, 'user_id' => 2, 'is_unlocked' => true]);

        $this->assertSame(['2', '1'], $this->ids($this->get('/api/discussions', 2)));
    }

    #[Test]
    public function an_unlock_of_a_group_tag_no_longer_counts(): void
    {
        // Up to 2.0.0-beta.1, members of the groups clicked "Unlock", and kept access after leaving the group.
        $this->database()->table('tag_user')->insert(['tag_id' => 3, 'user_id' => 2, 'is_unlocked' => true]);

        $this->assertSame(['1'], $this->ids($this->get('/api/discussions', 2)));
    }
}
