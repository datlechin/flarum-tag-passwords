# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

### Security

- Tag passwords are hashed. The migration hashes existing passwords.
- The discussion attribute `protectedPasswordTags` sent tag passwords to every visitor.
- Locked discussions and posts were only hidden by the frontend. The API now leaves them out or removes their content.
- Unlock attempts are rate limited.

### Changed

- **Breaking:** Tags are unlocked with `POST /api/tags/{id}/unlock` instead of `POST /api/datlechin/tag-passwords/auth`.
- **Breaking:** The `protectedGroups` tag attribute is replaced by `protectedGroupIds`, a list of group IDs only admins see.
- **Breaking:** The tag `password` attribute can be written but is never returned.
- **Breaking:** The `isTagUnlocked` and `isDiscussionUnlocked` abilities are removed.
- **Breaking:** Members of a group-restricted tag no longer have to unlock it, and leaving the group locks it again.
- Changing a tag's password locks it again for everyone.
- Admins are never locked out.
- Guests are asked to log in before unlocking a tag.
- Locked discussions cannot be replied to and locked tags cannot be used for new discussions.
- Unlocking a tag from a discussion no longer reloads the page.

### Fixed

- The unlock icon was never shown.
- Guests could "unlock" a tag without anything being unlocked.

### Removed

- **Breaking:** The tag attributes `isLockedIconDisplayed` and `isProtectedTagDisplayedFor*`. Use the forum attributes `showUnlockedTagIcon`, `showLockedTagsInSidebar` and `showLockedTagsOnTagsPage`.
- **Breaking:** The discussion attributes `protectedPasswordTags`, `protectedGroupPermissionTags`, `numberOfProtectedTags` and `isProtectedTagDisplayedFor*`. Use the discussion attribute `isUnlocked` and the forum attribute `canOpenLockedDiscussions`.
- **Breaking:** The post attribute `isUnlocked`.

[2.0.0]: https://github.com/datlechin/flarum-tag-passwords/releases/tag/v2.0.0
