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

enum Permission: string
{
    case ShowUnlockedIcon = 'flarum-tag-passwords.display_unlock_icon';
    case ShowInSidebar = 'flarum-tag-passwords.display_protected_tag_from_sidebar';
    case ShowOnTagsPage = 'flarum-tag-passwords.display_protected_tag_from_tags_page';
    case ShowInDiscussionList = 'flarum-tag-passwords.display_protected_tag_from_discussion_list';
    case ShowAuthor = 'flarum-tag-passwords.display_discussion_avatar';
    case ShowInPostList = 'flarum-tag-passwords.display_protected_tag_from_post_list';
    case OpenDiscussion = 'flarum-tag-passwords.display_protected_tag_from_discussion_page';
}
