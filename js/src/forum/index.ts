import app from 'flarum/forum/app';

import addDiscussionListLock from './addDiscussionListLock';
import addDiscussionPageLock from './addDiscussionPageLock';
import addPostListLock from './addPostListLock';
import addTagNavigationLocks from './addTagNavigationLocks';
import addTagPageLock from './addTagPageLock';

export { default as extend } from './extend';

app.initializers.add('datlechin-tag-passwords', () => {
  addTagNavigationLocks();
  addTagPageLock();
  addDiscussionListLock();
  addDiscussionPageLock();
  addPostListLock();
});
