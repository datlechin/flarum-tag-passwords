import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';

import commonExtend from '../common/extend';

const permissions = [
  ['display_unlock_icon', 'fas fa-unlock', 'unlock_icon'],
  ['display_protected_tag_from_sidebar', 'fas fa-bars', 'sidebar'],
  ['display_protected_tag_from_tags_page', 'fas fa-th-large', 'tags_page'],
  ['display_protected_tag_from_discussion_list', 'fas fa-list', 'discussion_list'],
  ['display_discussion_avatar', 'fas fa-user', 'author'],
  ['display_protected_tag_from_post_list', 'fas fa-comment', 'post_list'],
  ['display_protected_tag_from_discussion_page', 'fas fa-link', 'discussion_page'],
];

const admin = new Extend.Admin();

permissions.forEach(([name, icon, label]) => {
  admin.permission(
    () => ({
      permission: `flarum-tag-passwords.${name}`,
      icon,
      label: app.translator.trans(`datlechin-tag-passwords.admin.permissions.${label}_label`),
      allowGuest: true,
    }),
    'view'
  );
});

export default [...commonExtend, admin];
