# Exponential Announcement Banner

Site-wide notices that editors publish as content: a planned outage, new opening hours, a service disruption.
Each banner has a severity (information, warning, critical), an optional start and end, an optional link, and can be
aimed at some siteaccesses or at some parts of the tree. Visitors may dismiss it, and it comes back when an editor
publishes a new version.

The pages stay cacheable. A page carries only an empty region; a small script reads the live banners from one cached
JSON list per siteaccess and draws them. Publishing, changing or expiring a banner never empties the view cache or the
full page cache of a single page.

## What it solves

- **Editors own the message.** A banner is a content object of the class "Announcement banner", created, translated,
  scheduled, hidden and removed in the administration like any other content. No settings file, no deploy.
- **Schedules are exact.** Every cache layer is cut to the next moment a banner starts or ends, so a banner set to
  end at 18:00 is gone at 18:00, not "within the hour".
- **Aimed, not everywhere.** Empty targets mean every page of every siteaccess; a list of siteaccesses and a list of
  subtrees narrow it down.
- **Dismissal that respects edits.** The browser remembers "object 123, version 4 dismissed". Version 5 shows again.
  Critical banners can be made non-dismissible.
- **Accessible.** A `role="region"` landmark with a label, the severity spelled out in text, real buttons, Escape to
  dismiss, focus that never falls back to the top of the page, critical banners as `role="alert"`, AA contrast in
  light and dark.
- **No inline CSS.** One stylesheet with `--exp-ab-*` custom properties; the script only sets classes.

## What the kernel already gives you

Exponential 6 has two banner-like features of its own; use them where they fit:

- **Maintenance mode** (`./console exp:maintenance on|off|status`, class `expMaintenance`): takes the whole site
  offline with a 503 page and Retry-After, for a real maintenance window. It replaces the site, it does not annotate
  it.
- **Demo mode banner** (`EXP_DEMO_MODE=1`, operator `exp_demo_mode()`): a fixed notice in the administration, switched
  by the server environment, not by editors.

This extension adds what neither does: notices written by editors as content, shown on the live site while it stays
online, with schedules, severities, targets and dismissal.

## Install

```bash
composer require se7enxweb/exp_announcement_banner
```

Activate it in `settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_announcement_banner
```

Then create the content class (and, if you like, a folder for the banners), regenerate the autoloads and clear the
caches:

```bash
./console ext:exp_announcement_banner:install --dry-run
./console ext:exp_announcement_banner:install --folder-parent=43 --folder-name="Announcements"
./console exp:velocity deploy
```

The install command is idempotent: run it again after an upgrade and it adds any attribute a newer version needs.
See [doc/INSTALL.md](doc/INSTALL.md).

## Configuration

`extension/exp_announcement_banner/settings/exp_announcement_banner.ini.append.php`, every setting commented:

| Setting | Default | What it does |
|---|---|---|
| `[BannerSettings] ClassIdentifier` | `exp_announcement` | the class of a banner |
| `[BannerSettings] RootNodeID` | `1` | banners are looked for below this node |
| `[BannerSettings] MaxBanners` | `50` | at most this many are read |
| `[BannerSettings] CriticalDismissible` | `enabled` | `disabled`: critical banners can never be dismissed |
| `[CacheSettings] Cache` | `enabled` | keep the list per siteaccess in the cache directory |
| `[CacheSettings] MaxAge` | `60` | longest lifetime of a list, in seconds (cut to the next start or end) |
| `[RegionSettings] Storage` | `local` | `local` (localStorage, cookie fallback) or `cookie` |
| `[RegionSettings] AutoInject` | `enabled` | put the region into pages whose pagelayout does not include it |
| `[RegionSettings] AutoInjectPosition` | `body-start` | or `before-main` |
| `[RegionSettings] AutoInjectSiteAccessList[]` | empty | only these siteaccesses; empty: every one that does not ask for a login |

## Usage

1. In the administration, create an "Announcement banner" (in the folder made by the install command, or anywhere).
2. Fill in title and message, pick the severity, and optionally the dates, a link, siteaccesses and target pages.
3. Publish. The banner shows on the next page view (at most `MaxAge` seconds later on other web servers).

To place the region yourself, add one line to your pagelayout, outside every cache-block, right after the skip links:

```smarty
{include uri='design:exp_announcement_banner/region.tpl'}
```

Designs you cannot edit get it automatically (`AutoInject`). To draw banners on the server instead (no script
needed to see them), include `design:exp_announcement_banner/server.tpl`. Details for any design, including the
template operators `exp_announcement_banners()`, `exp_announcement_banner_ttl()` and
`exp_announcement_banner_path()`: [doc/DESIGN-INTEGRATION.md](doc/DESIGN-INTEGRATION.md). Day-to-day editing,
the JSON endpoint and security notes: [doc/USAGE.md](doc/USAGE.md).

## Compatibility

| Exponential | PHP | Status |
|---|---|---|
| Exponential 6.x | 7.4 - 8.6 | supported, tested on 6.0.15 |

Every PHP file is linted with PHP 7.4, 8.5 and 8.6. The browser script is ES5 and needs no build step.

**Older installs.** The code keeps to PHP 7.4 syntax and the classic legacy APIs. On older legacy kernels
(4.7, 5.4) there is no `console`: run `php extension/exp_announcement_banner/bin/php/install.php` and clear caches
with `php bin/php/ezcache.php --clear-all`. Check which content events your kernel sends (site.ini `[Event]`): where one of
content/publish, content/hide, content/move or content/remove is missing, a change made that way shows after `MaxAge`
seconds instead of at once;
include `region.tpl` in the pagelayout rather than relying on `AutoInject`.

## Tests

```bash
php tests/run.php
```

Kernel-free tests of the rules (schedules, targeting, order, cache lifetimes, safe links, dismissal tokens) and of the
region injection. Ends with PASS or FAIL.

## License

GNU General Public License v2.0 or any later version, see [LICENSE](LICENSE). Copyright (C) 1998 - 2026 Exponential
Foundation and 7x.
