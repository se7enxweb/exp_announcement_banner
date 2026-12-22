# Changelog

## 1.0.1

- Updated: the banner list and the node remembered for subtree targeting are kept for one request only, so a
  persistent PHP worker (Velocity) no longer serves stale banners or targets the previous page's subtree.

## 1.0.0

First release.

- Added: content class "Announcement banner" (`exp_announcement`), created and kept complete by
  `./console ext:exp_announcement_banner:install` (idempotent, `--dry-run`, optional banner folder).
- Added: severities information, warning and critical; start and end; optional link; siteaccess and subtree targets;
  per-banner dismissal that returns with every new version; critical banners can be made permanent.
- Added: cached JSON endpoint `exp_announcement_banner/list`, cut to the next start or end, with ETag and 304.
- Added: `design:exp_announcement_banner/region.tpl` (client-side drawing) and `server.tpl` (server-side drawing in a
  cache-block), an opt-in full view of a banner as a preview (`full.tpl`), and the operators `exp_announcement_banners()`,
  `exp_announcement_banner_ttl()` and `exp_announcement_banner_path()`.
- Added: automatic region for designs that do not include it (response/output filter, `[RegionSettings] AutoInject`).
- Added: accessible markup (region landmark, spoken severity, Escape to dismiss, managed focus, alert role for critical
  banners), light and dark tokens, no inline CSS.
- Added: request-shield rules for the endpoint, kernel-free tests.
