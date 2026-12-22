import app from 'flarum/admin/app';

import addTagProtectionFields from './addTagProtectionFields';

export { default as extend } from './extend';

app.initializers.add('datlechin-tag-passwords', () => {
  addTagProtectionFields();
});
