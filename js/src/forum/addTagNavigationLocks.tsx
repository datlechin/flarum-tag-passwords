import app from 'flarum/forum/app';
import { extend, override } from 'flarum/common/extend';
import IndexSidebar from 'flarum/forum/components/IndexSidebar';
import Icon from 'flarum/common/components/Icon';
import humanTime from 'flarum/common/helpers/humanTime';
import TagLinkButton from 'ext:flarum/tags/forum/components/TagLinkButton';
import TagsPage from 'ext:flarum/tags/forum/components/TagsPage';
import type Tag from 'ext:flarum/tags/common/models/Tag';
import type Mithril from 'mithril';

import { isDiscussionLocked, isLocked, isProtected, lockIcon } from './utils';

function isHidden(tag: Tag, permission: string): boolean {
  return isLocked(tag) && !app.forum.attribute<boolean>(permission);
}

export default function addTagNavigationLocks() {
  extend(IndexSidebar.prototype, 'navItems', function (items) {
    const current = app.currentTag();

    app.store.all<Tag>('tags').forEach((tag) => {
      if (tag !== current && isHidden(tag, 'showLockedTagsInSidebar')) {
        items.remove('tag' + tag.id());
      }
    });
  });

  extend(TagLinkButton.prototype, 'linkItems', function (items, tag) {
    if (!tag || !isProtected(tag)) return;

    if (isLocked(tag)) {
      items.add('lock', <Icon name={lockIcon(tag)} className="Button-icon TagPasswords-lock" />, 80);
    } else if (app.forum.attribute<boolean>('showUnlockedTagIcon')) {
      items.add('lock', <Icon name="fas fa-unlock" className="Button-icon TagPasswords-lock" />, 80);
    }
  });

  override(TagsPage.prototype, 'tagTileListView', function (original, pinned) {
    return original(pinned.filter((tag) => !isHidden(tag, 'showLockedTagsOnTagsPage')));
  });

  override(TagsPage.prototype, 'cloudView', function (original, cloud) {
    return original(cloud.filter((tag) => !isHidden(tag, 'showLockedTagsOnTagsPage')));
  });

  extend(TagsPage.prototype, 'tagTileView', function (vdom: Mithril.Vnode<any>, tag) {
    const children = vdom.children as Mithril.Vnode<any>[];
    const hiddenChildren = ((tag.children() || []) as Tag[]).filter((child) => isHidden(child, 'showLockedTagsOnTagsPage'));

    if (hiddenChildren.length) {
      const hrefs = hiddenChildren.map((child) => app.route.tag(child));
      const list = (children[0]?.children as Mithril.Vnode<any>[] | undefined)?.find((child) => child?.attrs?.className === 'TagTile-children');

      // Each child tag is a [link, ' '] fragment.
      if (list) {
        list.children = (list.children as Mithril.Vnode<any>[]).filter(
          (fragment) => !hrefs.includes((fragment?.children as Mithril.Vnode<any>[] | undefined)?.[0]?.attrs?.href)
        );
      }
    }

    const index = children.findIndex((child) => child?.attrs?.className === 'TagTile-lastPostedDiscussion');

    if (index === -1) return;

    const discussion = tag.lastPostedDiscussion();

    if (isLocked(tag)) {
      children[index] = (
        <span className="TagTile-lastPostedDiscussion">
          <span className="TagTile-lastPostedDiscussion-title">
            <Icon name={lockIcon(tag)} />{' '}
            {app.translator.trans(
              tag.isPasswordProtected()
                ? 'datlechin-tag-passwords.forum.tags_page.password_protected_text'
                : 'datlechin-tag-passwords.forum.tags_page.group_protected_text'
            )}
          </span>
        </span>
      );
    } else if (discussion && isDiscussionLocked(discussion)) {
      children[index] = (
        <span className="TagTile-lastPostedDiscussion">
          <span className="TagTile-lastPostedDiscussion-title">
            <Icon name="fas fa-lock" /> {app.translator.trans('datlechin-tag-passwords.forum.discussion.title')}
          </span>
          {humanTime(discussion.lastPostedAt()!)}
        </span>
      );
    }
  });
}
