<?php /* #?ini charset="utf-8"?

[BannerSettings]
# Content class of a banner. bin/php/install.php creates it with this identifier.
ClassIdentifier=exp_announcement
# Banners are looked for below this node (1: the whole tree). Narrow it to the folder you keep them in when the tree
# is large: the lookup is one subtree fetch either way.
RootNodeID=1
# At most this many banners are read (newest first). More than a handful on one page helps nobody.
MaxBanners=50
# enabled: the editor's "Visitors may dismiss it" checkbox decides for critical banners too.
# disabled: critical banners can never be dismissed, whatever the checkbox says.
CriticalDismissible=enabled

[CacheSettings]
# enabled: the list of a siteaccess is kept in var/<site>/cache/exp_announcement_banner/ (through the cluster file
# handler) and sent with Cache-Control: public, max-age. disabled: computed on every request, sent with max-age as
# well. Publishing, hiding, moving or removing content empties the cache at once on the node that did it.
Cache=enabled
# Seconds a list may be kept at most. It is cut shorter when a banner starts or ends earlier, so schedules are exact
# to the second. Other web nodes and browsers see a change within this time.
MaxAge=60

[RegionSettings]
# Where the browser keeps the banners a visitor dismissed: local (localStorage, a cookie when it is not available)
# or cookie (a first-party cookie, exp_ab_dismissed, also readable by your server code).
Storage=local
# enabled: pages whose pagelayout does not include design:exp_announcement_banner/region.tpl get the region
# anyway, through the response/output filter, so banners work on any design the moment the extension is active.
# Siteaccesses that ask for a login (administrations) are left alone unless listed below. A pagelayout that includes
# region.tpl decides the place itself and is never given a second region.
# disabled: only pagelayouts that include region.tpl show banners.
AutoInject=enabled
# body-start: first thing in <body>. before-main: right before the first <main> (body-start when there is none).
AutoInjectPosition=body-start
# Only these siteaccesses get the injected region. Empty: every siteaccess that does not ask for a login.
AutoInjectSiteAccessList[]

*/ ?>
