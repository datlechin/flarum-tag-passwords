import type Stream from 'flarum/common/utils/Stream';

declare module 'ext:flarum/tags/common/models/Tag' {
  export default interface Tag {
    isPasswordProtected: () => boolean;
    isGroupProtected: () => boolean;
    isUnlocked: () => boolean;
    protectedGroupIds: () => number[] | null | undefined;
  }
}

declare module 'ext:flarum/tags/admin/components/EditTagModal' {
  export default interface EditTagModal {
    requirePassword: Stream<boolean>;
    newPassword: Stream<string>;
    restrictToGroups: Stream<boolean>;
    protectedGroupIds: Stream<string[]>;
  }
}

declare module 'flarum/common/models/Discussion' {
  export default interface Discussion {
    isUnlocked: () => boolean | undefined;
  }
}
