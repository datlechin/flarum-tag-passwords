import Extend from 'flarum/common/extenders';
import Discussion from 'flarum/common/models/Discussion';
import Tag from 'ext:flarum/tags/common/models/Tag';

export default [
  new Extend.Model(Tag)
    .attribute<boolean>('isPasswordProtected')
    .attribute<boolean>('isGroupProtected')
    .attribute<boolean>('isUnlocked')
    .attribute<number[] | null>('protectedGroupIds'),

  new Extend.Model(Discussion).attribute<boolean>('isUnlocked'),
];
