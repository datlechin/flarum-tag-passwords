import app from 'flarum/forum/app';
import { override } from 'flarum/common/extend';
import IndexPage from 'flarum/forum/components/IndexPage';
import ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';

import UnlockForms from './components/UnlockForms';
import { lockedTags } from './utils';

export default function addTagPageLock() {
  override(IndexPage.prototype, 'contentItems', function (original) {
    const tag = app.currentTag();
    const tags = tag ? [tag.parent() || undefined, tag] : [];

    if (!lockedTags(tags).length) return original();

    const items = new ItemList<Mithril.Children>();

    items.add(
      'tagPasswords',
      <UnlockForms
        tags={lockedTags(tags)}
        onunlock={() => {
          if (!lockedTags(tags).length) app.discussions.refresh();
        }}
      />
    );

    return items;
  });
}
