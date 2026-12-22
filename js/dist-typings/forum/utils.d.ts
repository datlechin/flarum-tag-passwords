import type Discussion from 'flarum/common/models/Discussion';
import type Tag from 'ext:flarum/tags/common/models/Tag';
export declare function isLocked(tag: Tag): boolean;
export declare function isProtected(tag: Tag): boolean;
export declare function isDiscussionLocked(discussion: Discussion): boolean;
export declare function lockedTags(tags: (Tag | undefined | null | false)[] | false | undefined): Tag[];
export declare function lockIcon(tag?: Tag): string;
