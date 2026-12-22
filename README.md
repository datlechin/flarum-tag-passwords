# Tag Passwords

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/datlechin/flarum-tag-passwords.svg)](https://packagist.org/packages/datlechin/flarum-tag-passwords) [![Total Downloads](https://img.shields.io/packagist/dt/datlechin/flarum-tag-passwords.svg)](https://packagist.org/packages/datlechin/flarum-tag-passwords) [![Sponsor](https://img.shields.io/github/sponsors/datlechin?logo=githubsponsors&label=Sponsor)](https://github.com/sponsors/datlechin)

A [Flarum](https://flarum.org) extension. Protect tags with a password or restrict them to groups.

## Features

- Set a password on a tag. Members enter it once to see the tag's discussions.
- Restrict a tag to groups. Only their members see the tag's discussions.
- A tag with both needs both: the right group and the password.
- Changing the password locks the tag again for everyone.
- Locked discussions are left out of discussion lists, search, user profiles and notifications.
- Guests are asked to log in before they can unlock a tag.
- Admins are never locked out.

Edit a tag in **Admin → Tags** to protect it.

## Installation

Install with composer:

```sh
composer require datlechin/flarum-tag-passwords
```

## Updating

```sh
composer update datlechin/flarum-tag-passwords
php flarum migrate
php flarum cache:clear
```

## Permissions

No group has these by default.

| Permission | Allows |
| --- | --- |
| Show an unlock icon on unlocked tags | An unlock icon next to protected tags the user has unlocked. |
| Show locked tags in the sidebar | Locked tags in the forum sidebar. |
| Show locked tags on the tags page | Locked tags on the tags page. |
| Show locked discussions in discussion lists | Locked discussions in lists, without their title. |
| Show who started locked discussions | Who started and last replied to locked discussions. |
| Show locked posts on user profiles | Posts from locked discussions on profiles, without their content. |
| Open locked discussions from a link | The discussion page of a locked discussion, with a form to unlock it. |

## Sponsors

If this extension is useful to you, you can sponsor the work via [GitHub Sponsors](https://github.com/sponsors/datlechin) or [Buy Me a Coffee](https://buymeacoffee.com/ngoquocdat).

## Links

- [Packagist](https://packagist.org/packages/datlechin/flarum-tag-passwords)
- [GitHub](https://github.com/datlechin/flarum-tag-passwords)
- [Discuss](https://discuss.flarum.org/d/30014)

## Credits

- [Ngo Quoc Dat](https://github.com/datlechin)
- [Yippy](https://github.com/Yippy)
- [All Contributors](../../contributors)
