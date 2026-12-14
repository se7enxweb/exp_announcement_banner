{* The announcement region with its banners drawn on the server, for designs that want the banners in the HTML
   (no request after the page, works without JavaScript). Include it instead of region.tpl:

     {include uri='design:exp_announcement_banner/server.tpl'}

   The cache-block keeps it until the next banner starts or ends (exp_announcement_banner_ttl()), per page path; a
   published banner empties the list cache, and the block follows within [CacheSettings] MaxAge. The script still
   wires the dismiss buttons and hides what the visitor dismissed earlier. *}
{def $ab_node_id = 0}
{if and( is_set( $exp_ab_node_id ), $exp_ab_node_id )}
    {set $ab_node_id = $exp_ab_node_id}
{elseif and( is_set( $module_result ), is_set( $module_result.node_id ) )}
    {set $ab_node_id = $module_result.node_id}
{/if}
{def $ab_path = exp_announcement_banner_path( $ab_node_id )}
{cache-block keys=array( 'exp_announcement_banner', $ab_path ) expiry=exp_announcement_banner_ttl()}
<div class="exp-ab-region" id="exp-announcements" role="region" tabindex="-1"
     aria-label="{'Site announcements'|i18n( 'extension/exp_announcement_banner' )|wash}"
     data-exp-announcements="" data-rendered="server"
     data-path="{$ab_path|wash}"
     data-storage="{ezini( 'RegionSettings', 'Storage', 'exp_announcement_banner.ini' )|wash}"
     data-label-dismissed="{'Announcement dismissed.'|i18n( 'extension/exp_announcement_banner' )|wash}">
    <div class="exp-ab-list">
    {foreach exp_announcement_banners( $ab_path ) as $ab_banner}
        {include uri='design:exp_announcement_banner/banner.tpl' banner=$ab_banner}
    {/foreach}
    </div>
    <p class="exp-ab-status" aria-live="polite"></p>
</div>
{/cache-block}
{foreach ezcssfiles( array( 'exp_announcement_banner.css' ) ) as $ab_css}
<link rel="stylesheet" href="{$ab_css}">
{/foreach}
{foreach ezscriptfiles( array( 'exp_announcement_banner.js' ) ) as $ab_js}
<script defer src="{$ab_js}"></script>
{/foreach}
{undef $ab_node_id $ab_path}
