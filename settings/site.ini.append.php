<?php /* #?ini charset="utf-8"?

# The template operators exp_announcement_banners(), exp_announcement_banner_ttl() and exp_announcement_banner_path()
[TemplateSettings]
ExtensionAutoloadPath[]=exp_announcement_banner

# The banner list is for every visitor, anonymous ones included
[RoleSettings]
PolicyOmitList[]=exp_announcement_banner/list

# A published banner, and every change of the tree that can hide or remove one, empties the cached lists at once.
# content/view remembers the node of the page (for subtree targets); response/output puts the region into pages that
# do not include it, while [RegionSettings] AutoInject=enabled in exp_announcement_banner.ini (else the page is
# returned untouched).
[Event]
Listeners[]=content/publish@expAnnouncementBanner::onPublish
Listeners[]=content/hide@expAnnouncementBanner::onTreeChange
Listeners[]=content/move@expAnnouncementBanner::onTreeChange
Listeners[]=content/remove@expAnnouncementBanner::onTreeChange
Listeners[]=content/view@expAnnouncementBannerInjector::rememberNode
Listeners[]=response/output@expAnnouncementBannerInjector::output

*/ ?>
