{* The announcement region (exp_announcement_banner). Include it once in a pagelayout, where banners belong (usually
   the first thing in <body>, after the skip links):

     {include uri='design:exp_announcement_banner/region.tpl'}

   Keep it outside every cache-block, or key the cache-block by $module_result.node_id: the region carries the page's
   path, which differs from page to page. It carries no banner: the browser script reads them from the cached
   endpoint exp_announcement_banner/list and draws them here, so pages stay in the view cache and the full page cache
   when banners are published, changed or expire.

   Pagelayouts that do not include it get it through the response/output filter when [RegionSettings] AutoInject is
   enabled (exp_announcement_banner.ini). Styles and script come from the design.ini lists; the two loops at the end
   add only what the page has not loaded yet. *}
{def $ab_node_id = 0}
{if and( is_set( $exp_ab_node_id ), $exp_ab_node_id )}
    {set $ab_node_id = $exp_ab_node_id}
{elseif and( is_set( $module_result ), is_set( $module_result.node_id ) )}
    {set $ab_node_id = $module_result.node_id}
{/if}
{def $ab_path = exp_announcement_banner_path( $ab_node_id )
     $ab_storage = ezini( 'RegionSettings', 'Storage', 'exp_announcement_banner.ini' )}
<div class="exp-ab-region" id="exp-announcements" role="region" tabindex="-1"
     aria-label="{'Site announcements'|i18n( 'extension/exp_announcement_banner' )|wash}"
     data-exp-announcements="{'exp_announcement_banner/list'|ezurl( 'no' )|wash}"
     data-path="{$ab_path|wash}"
     data-storage="{$ab_storage|wash}"
     data-label-info="{'Information'|i18n( 'extension/exp_announcement_banner' )|wash}"
     data-label-warning="{'Warning'|i18n( 'extension/exp_announcement_banner' )|wash}"
     data-label-critical="{'Critical'|i18n( 'extension/exp_announcement_banner' )|wash}"
     data-label-dismiss="{'Dismiss announcement'|i18n( 'extension/exp_announcement_banner' )|wash}"
     data-label-dismissed="{'Announcement dismissed.'|i18n( 'extension/exp_announcement_banner' )|wash}"
     data-label-more="{'Read more'|i18n( 'extension/exp_announcement_banner' )|wash}">
    <div class="exp-ab-list"></div>
    <p class="exp-ab-status" aria-live="polite"></p>
</div>
{foreach ezcssfiles( array( 'exp_announcement_banner.css' ) ) as $ab_css}
<link rel="stylesheet" href="{$ab_css}">
{/foreach}
{foreach ezscriptfiles( array( 'exp_announcement_banner.js' ) ) as $ab_js}
<script defer src="{$ab_js}"></script>
{/foreach}
{undef $ab_node_id $ab_path $ab_storage}
