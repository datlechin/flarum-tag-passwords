import type Discussion from 'flarum/common/models/Discussion';
import type Tag from 'ext:flarum/tags/common/models/Tag';

export function isLocked(tag: Tag): boolean {
  return tag.isUnlocked() === false;
}

export function isProtected(tag: Tag): boolean {
  return tag.isPasswordProtected() || tag.isGroupProtected();
}

export function isDiscussionLocked(discussion: Discussion): boolean {
  return discussion.isUnlocked() === false;
}

export function lockedTags(tags: (Tag | undefined | null | false)[] | false | undefined): Tag[] {
  return (tags || []).filter((tag): tag is Tag => !!tag && isLocked(tag));
}

export function lockIcon(tag?: Tag): string {
  return tag && !tag.isPasswordProtected() ? 'fas fa-user-lock' : 'fas fa-lock';
}
