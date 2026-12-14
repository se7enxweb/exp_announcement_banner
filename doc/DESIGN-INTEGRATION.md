# Adding announcement banners to any design

There are three ways to get the region onto your pages. Pick one per design.

## 1. Nothing at all (automatic)

With `[RegionSettings] AutoInject=enabled` (the default) the extension puts the region right after `<body>` (or
before the first `<main>` with `AutoInjectPosition=before-main`) of every HTML page whose pagelayout does not include
it. Administrations (siteaccesses with `RequireUserLogin=true`) are skipped unless listed in
`AutoInjectSiteAccessList[]`. Good for designs you cannot edit, such as a theme installed by Composer.

## 2. One line in the pagelayout (recommended)

```smarty
<body>
    {* skip links first, so keyboard users still reach the content in one step *}
    <a class="skip-link" href="#main">Skip to main content</a>

    {include uri='design:exp_announcement_banner/region.tpl'}

    <header>...</header>
```

- Put it **outside every cache-block**. The region carries the page's path string (for subtree targets), which differs
  per page. If it has to sit inside one, add the node to the keys: `{cache-block keys=array( $module_result.node_id )}`.
- The region is empty in the HTML. It costs one small cached request after the page has loaded and never puts a
  banner into the view cache.
- Styles and script: `design.ini` lists `exp_announcement_banner.css` in `[StylesheetSettings] CSSFileList[]` and
  `exp_announcement_banner.js` in `[JavaScriptSettings] JavaScriptList[]`. A pagelayout that loads those lists
  (`ezcss_load()`, `ezscript_load()`) gets them in the head; `region.tpl` adds whatever the page has not loaded yet,
  so designs with their own asset lists work too and nothing loads twice.

## 3. Banners in the HTML (server-side)

```smarty
{include uri='design:exp_announcement_banner/server.tpl'}
```

The banners are drawn into the page inside a cache-block that expires when the next banner starts or ends
(`exp_announcement_banner_ttl()`), keyed by the page's path string. They are visible without JavaScript; the script
only wires the dismiss buttons and removes what the visitor dismissed earlier. Use it when the page must show the
notice even with scripts off. The trade-off: the banner lives in the page, so a published change reaches pages as the
template-block cache expires (at most `[CacheSettings] MaxAge` later), not at once.

### Your own markup

The operators give you the data; `design:exp_announcement_banner/banner.tpl` is a ready-made item:

```smarty
{def $path = exp_announcement_banner_path( $module_result.node_id )}
{cache-block keys=array( 'my-banners', $path ) expiry=exp_announcement_banner_ttl()}
<div class="exp-ab-region" role="region" aria-label="Site announcements" tabindex="-1"
     data-exp-announcements="" data-rendered="server">
    <div class="exp-ab-list">
    {foreach exp_announcement_banners( $path ) as $banner}
        {include uri='design:exp_announcement_banner/banner.tpl' banner=$banner}
    {/foreach}
    </div>
    <p class="exp-ab-status" aria-live="polite"></p>
</div>
{/cache-block}
{undef $path}
```

| Operator | Returns |
|---|---|
| `exp_announcement_banners( $path )` | live banners of this siteaccess for a page with that path string (empty: only banners for every page) |
| `exp_announcement_banner_ttl()` | seconds until the list changes by itself, for `expiry=` |
| `exp_announcement_banner_path( $node_id )` | the node's path string (`/1/2/64/`), empty when there is none |

## A preview page for banners (optional)

`design:exp_announcement_banner/full.tpl` shows a banner as visitors see it, with its schedule and targets. It is not
switched on by the extension, because an override in the extension's own settings would also replace the
administration's full view. Enable it for a front siteaccess in `settings/siteaccess/<front>/override.ini.append.php`:

```ini
[exp_announcement_full]
Source=node/view/full.tpl
MatchFile=exp_announcement_banner/full.tpl
Subdir=templates
Match[class_identifier]=exp_announcement
```

## Matching your design

Override the custom properties in your own stylesheet, loaded after the extension's:

```css
:root {
    --exp-ab-font-size: 0.9375rem;
    --exp-ab-max-width: 72rem;          /* aligns the text with your content column */
    --exp-ab-radius: 0;
    --exp-ab-info-bg: #eef6ff;
    --exp-ab-info-fg: #0a2540;
    --exp-ab-info-accent: #0a66c2;
}
html[data-theme="dark"] {
    --exp-ab-info-bg: #0b1f33;
    --exp-ab-info-fg: #e6f0ff;
}
```

Keep text against background at 4.5:1 or more in both schemes. Dark values apply with `prefers-color-scheme: dark`
and with `html[data-theme="dark"]`, `html[data-bs-theme="dark"]`, `html[data-a4-theme="dark"]` or `html.dark`;
`html[data-theme="light"]` keeps the light ones. Never add `style=""` attributes: the script relies on classes only.

## Words

Every visible word goes through `i18n( 'extension/exp_announcement_banner' )`: "Site announcements", "Information",
"Warning", "Critical", "Dismiss announcement", "Announcement dismissed.", "Read more". Translate them in your site's
translation file under that context.
