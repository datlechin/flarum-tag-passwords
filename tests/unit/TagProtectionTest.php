<?php

/*
 * This file is part of datlechin/flarum-tag-passwords.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\TagPasswords\Tests\unit;

use Datlechin\TagPasswords\TagProtection;
use Flarum\Tags\Tag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class TagProtectionTest extends TestCase
{
    /**
     * @return array<string, array{mixed, list<int>}>
     */
    public static function storedGroups(): array
    {
        return [
            'none' => [null, []],
            'empty' => [[], []],
            'objects' => [[['id' => 4], ['id' => '5']], [4, 5]],
            'ids' => [[4, '5'], [4, 5]],
            'duplicates' => [[['id' => 4], 4], [4]],
            'junk' => [[['name' => 'Mods'], 'x', null], []],
        ];
    }

    #[Test]
    #[DataProvider('storedGroups')]
    public function it_reads_the_stored_group_ids(mixed $stored, array $expected): void
    {
        $tag = new Tag;
        $tag->setRawAttributes(['protected_groups' => $stored === null ? null : json_encode($stored)]);
        $tag->mergeCasts(['protected_groups' => 'array']);

        $this->assertSame($expected, TagProtection::groupIds($tag));
        $this->assertSame($expected !== [], TagProtection::hasGroups($tag));
    }

    #[Test]
    public function an_empty_password_is_no_password(): void
    {
        $tag = new Tag;
        $tag->setRawAttributes(['password' => '']);

        $this->assertFalse(TagProtection::hasPassword($tag));
        $this->assertFalse(TagProtection::isProtected($tag));
    }
}
