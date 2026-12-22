import app from 'flarum/forum/app';
import { extend, override } from 'flarum/common/extend';
import Discussion from 'flarum/common/models/Discussion';
import Badge from 'flarum/common/components/Badge';
import DiscussionHero from 'flarum/forum/components/DiscussionHero';
import DiscussionPage from 'flarum/forum/components/DiscussionPage';
import ItemList from 'flarum/common/utils/ItemList';
import extractText from 'flarum/common/utils/extractText';
import type Post from 'flarum/common/models/Post';
import type Mithril from 'mithril';

import UnlockForms from './components/UnlockForms';
import { isDiscussionLocked, lockedTags, lockIcon } from './utils';

export default function addDiscussionPageLock() {
  extend(Discussion.prototype, 'badges', function (badges) {
    if (isDiscussionLocked(this)) {
      badges.add(
        'protected',
        <Badge
          type="protected"
          icon={lockIcon(lockedTags(this.tags())[0])}
          label={app.translator.trans('datlechin-tag-passwords.forum.badge.protected_tooltip')}
        />
      );
    }
  });

  extend(DiscussionHero.prototype, 'items', function (items) {
    if (isDiscussionLocked(this.attrs.discussion)) {
      items.setContent('title', <h1 className="DiscussionHero-title">{app.translator.trans('datlechin-tag-passwords.forum.discussion.title')}</h1>);
    }
  });

  extend(DiscussionPage.prototype, 'show', function (_, discussion) {
    if (isDiscussionLocked(discussion)) {
      app.setTitle(extractText(app.translator.trans('datlechin-tag-passwords.forum.discussion.title')));
    }
  });

  override(DiscussionPage.prototype, 'sidebarItems', function (original) {
    const discussion = app.current.get('discussion');

    return discussion && isDiscussionLocked(discussion) ? new ItemList<Mithril.Children>() : original();
  });

  extend(DiscussionPage.prototype, 'view', function (vdom: Mithril.Vnode<any>) {
    const discussion = app.current.get('discussion');

    if (this.loading || !discussion || !isDiscussionLocked(discussion)) return;

    const tags = lockedTags(discussion.tags());

    vdom.children = [
      <UnlockForms
        tags={tags}
        onunlock={() => {
          if (tags.some((tag) => tag.isUnlocked() === false)) return;

          // The store holds the posts without their content.
          app.store
            .all<Post>('posts')
            .filter((post) => post.discussion() === discussion)
            .forEach((post) => app.store.remove(post));

          if (app.discussions.hasItems()) app.discussions.refresh();

          this.load();
        }}
      />,
    ];
  });
}
