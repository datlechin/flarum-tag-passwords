import app from 'flarum/forum/app';
import { override } from 'flarum/common/extend';
import PostListItem from 'flarum/forum/components/PostListItem';
import Icon from 'flarum/common/components/Icon';

import { isDiscussionLocked } from './utils';

export default function addPostListLock() {
  override(PostListItem.prototype, 'view', function (original) {
    const discussion = this.attrs.post.discussion();

    if (!discussion || !isDiscussionLocked(discussion)) return original();

    return (
      <div className="PostListItem PostListItem--locked">
        <div className="PostListItem-discussion">
          <Icon name="fas fa-lock" /> {app.translator.trans('datlechin-tag-passwords.forum.post_list.locked_text')}
        </div>
      </div>
    );
  });
}
