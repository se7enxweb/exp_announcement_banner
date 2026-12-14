# Installing exp_announcement_banner

## 1. Get the code

```bash
composer require se7enxweb/exp_announcement_banner
```

Composer places it in `extension/exp_announcement_banner` (package type `exponential-extension`). Without Composer,
clone `https://github.com/se7enxweb/exp_announcement_banner` into `extension/exp_announcement_banner`.

## 2. Activate it

`settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_announcement_banner
```

## 3. Create the content class

```bash
./console ext:exp_announcement_banner:install --dry-run          # what it would do
./console ext:exp_announcement_banner:install                    # the class "Announcement banner" (exp_announcement)
./console ext:exp_announcement_banner:install --folder-parent=43 --folder-name="Announcements"   # and a folder for banners
```

Options: `--admin-user=<login>` owns what is created (default `admin`); `--clear-cache` only empties the cached lists.
The command is idempotent and ends with PASS or FAIL. Run it again after every upgrade: a class that exists gets the
attributes a newer version needs, appended as optional, and nothing else is changed.

The class:

| Attribute | Type | Notes |
|---|---|---|
| `title` | Text line | required, 120 characters |
| `message` | Text block | required, plain text; line breaks are kept |
| `severity` | Selection | Information, Warning, Critical |
| `dismissible` | Checkbox | checked by default |
| `start_date` | Date and time | empty: at once |
| `end_date` | Date and time | empty: until removed; the end is exclusive |
| `link` | URL | optional; only http(s), site paths (`/...`) and mailto: are drawn |
| `siteaccesses` | Text line | comma separated names; empty: every siteaccess |
| `target_subtrees` | Object relations | the banner shows on these pages and every page below; empty: every page |

## 4. Deploy

```bash
./console exp:velocity deploy          # autoloads, INI and template caches, PHP-FPM reload
```

or by hand: `php bin/php/ezpgenerateautoloads.php -e`, `php bin/php/ezcache.php --clear-all`, reload PHP-FPM.

## 5. Let editors in

Editors need the usual `content/create` and `content/edit` policies for the class `exp_announcement` in the folder you
keep banners in. Visitors need nothing: `exp_announcement_banner/list` is in `[RoleSettings] PolicyOmitList[]`.

## 6. request-shield (optional)

With `se7enxweb/exp_request_shield`, copy `rules/exp-announcement-banner.rules` next to your main rule file and add
`include exp-announcement-banner.rules` after `include exponential.rules`. It keeps the browser check off the JSON
endpoint and gives it a generous per-visitor budget. Check with `bin/request-shield test <main.rules>`.

## Removing it

Remove the `ActiveExtensions[]` line and deploy. The class and the banner objects stay as content; delete them in the
administration if you no longer want them.
