import app from 'flarum/forum/app';
import { extend, override } from 'flarum/common/extend';
import DiscussionListItem from 'flarum/forum/components/DiscussionListItem';
import Link from 'flarum/common/components/Link';
import humanTime from 'flarum/common/helpers/humanTime';
import listItems from 'flarum/common/helpers/listItems';

import { isDiscussionLocked, lockedTags } from './utils';

export default function addDiscussionListLock() {
  override(DiscussionListItem.prototype, 'mainView', function (original) {
    const discussion = this.attrs.discussion;

    if (!isDiscussionLocked(discussion)) return original();

    const tag = lockedTags(discussion.tags())[0];
    const href = app.forum.attribute<boolean>('canOpenLockedDiscussions') || !tag ? app.route.discussion(discussion) : app.route.tag(tag);

    return (
      <Link href={href} className="DiscussionListItem-main">
        <h2 className="DiscussionListItem-title">{app.translator.trans('datlechin-tag-passwords.forum.discussion.title')}</h2>
        <ul className="DiscussionListItem-info">{listItems(this.infoItems().toArray())}</ul>
      </Link>
    );
  });

  extend(DiscussionListItem.prototype, 'infoItems', function (items) {
    const discussion = this.attrs.discussion;

    if (isDiscussionLocked(discussion) && !discussion.lastPostedUser()) {
      items.remove('terminalPost');
    }
  });

  override(DiscussionListItem.prototype, 'authorTooltipText', function (original, user) {
    if (user || !isDiscussionLocked(this.attrs.discussion)) return original(user);

    return app.translator.trans('datlechin-tag-passwords.forum.discussion_list.started_text', { ago: humanTime(this.attrs.discussion.createdAt()!) });
  });
}
