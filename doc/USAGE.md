# Using exp_announcement_banner

## Publishing a banner

1. Create an "Announcement banner" in the administration, in the banner folder or anywhere in the tree.
2. Title and message are what visitors read. Keep the title short; the message is plain text.
3. Severity sets colour, icon and the spoken label ("Warning:"). Use Critical sparingly: it is announced to screen
   reader users the moment it appears.
4. "Visitors may dismiss it": leave it checked unless the banner must stay. Setting
   `[BannerSettings] CriticalDismissible=disabled` makes every critical banner permanent.
5. Optional: start and end, a link (with its text), siteaccesses, target pages.
6. Publish. A new version of a banner shows again to everyone who dismissed the earlier one.

To pause a banner, hide it or move it to the trash. Hiding a folder hides every banner below it. Drafts never show.

Several banners show in this order: critical, warning, information; within a severity the latest start first.

## How it works

| Part | What it does |
|---|---|
| `exp_announcement_banner/list` | GET, JSON: the live banners of the request's siteaccess (`now`, `expires`, `banners[]`) |
| `design:exp_announcement_banner/region.tpl` | the empty region with the endpoint, the page's path string and the words |
| `exp_announcement_banner.js` | reads the list, keeps the banners for this page, skips the dismissed ones, draws the rest |
| `response/output` filter | puts `region.tpl` into pages that lack it (`[RegionSettings] AutoInject`) |
| content/* listeners | empty the cached lists when banners or the tree change |

One item of `banners[]`:

```json
{"id":123,"token":"123.4","severity":"warning","title":"New opening hours","message":"Support answers ...",
 "dismissible":true,"link":{"url":"/support","text":"Details"},"paths":["/1/2/64/"],"start":0,"end":1799999999}
```

`token` is `<object id>.<version>`; the browser stores it when the banner is dismissed (localStorage key
`exp-announcement-dismissed`, or the cookie `exp_ab_dismissed` with `Storage=cookie` or when localStorage is not
available). Dismissals of banners that no longer exist are dropped from storage on the next page view.

### Caching

- The list of a siteaccess is kept in `var/<site>/cache/exp_announcement_banner/<siteaccess>.json` (cluster file
  handler) for `[CacheSettings] MaxAge` seconds, cut to the next start or end of a banner of that siteaccess.
- The endpoint answers with `Cache-Control: public, max-age=<the same remaining time>`, `Expires` and an `ETag`
  (304 on a match). Browsers, Velocity's response cache and proxies may keep it that long and no longer.
- Pages carry no banner, so they are never purged for one.
- Publishing a banner, or hiding, moving or removing content, empties the cached lists at once on the web server that
  did it. Other web servers with their own `var/` follow within `MaxAge` seconds.

The endpoint reads banners without the visitor's permissions, because one answer serves every visitor of the
siteaccess. A banner is public by nature: do not put banners in places only some users may read.

## Test it by hand

1. Publish an information banner without targets: it shows on every page of every siteaccess that has the region.
2. Dismiss it (the button, or Escape while focus is inside it): it disappears, focus moves on, and it stays away on
   the next page.
3. Edit the banner and publish: it shows again.
4. Set an end one minute ahead: `exp_announcement_banner/list` answers with `max-age` of at most 60 seconds, and the
   banner is gone at that minute.
5. Set a siteaccess that is not the current one: the banner is not in the list.
6. Pick a target page: the banner shows on it and below it only.
7. Check the endpoint: `curl -sI https://<site>/exp_announcement_banner/list` shows `Cache-Control: public, max-age`.

## Security

- The endpoint is GET only (405 otherwise), sends `X-Content-Type-Options: nosniff`, and publishes only title, message,
  severity, dates, link, paths and ids of published, visible banners.
- The script builds every element with `textContent`; it never parses HTML from the server. Server-side templates
  escape everything with `|wash`.
- Links are drawn only for `http://`, `https://`, site paths and `mailto:`; `javascript:`, `data:` and
  protocol-relative links are dropped on the server.
- The dismissal cookie is first-party, `SameSite=Lax`, `Secure` on HTTPS, and holds ids and version numbers only.
