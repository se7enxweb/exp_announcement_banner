{* Full view of an announcement banner for a front siteaccess: a preview of the banner as visitors see it, then its
   schedule and targets. Not switched on by the extension (an override in the extension's settings would also replace
   the administration's full view). Enable it per front siteaccess in settings/siteaccess/<front>/override.ini.append.php:

     [exp_announcement_full]
     Source=node/view/full.tpl
     MatchFile=exp_announcement_banner/full.tpl
     Subdir=templates
     Match[class_identifier]=exp_announcement
*}
{def $ab_map = $node.data_map
     $ab_severities = array( 'info', 'warning', 'critical' )
     $ab_severity = 'info'
     $ab_link = false()}
{if and( is_set( $ab_map.severity ), $ab_map.severity.content|count )}
    {set $ab_severity = $ab_severities[$ab_map.severity.content[0]]}
{/if}
{if and( is_set( $ab_map.link ), $ab_map.link.content )}
    {set $ab_link = hash( 'url', $ab_map.link.content, 'text', $ab_map.link.data_text )}
{/if}
<article class="exp-ab-preview">
    <h1>{$node.name|wash}</h1>
    {include uri='design:exp_announcement_banner/banner.tpl'
             banner=hash( 'id', $node.contentobject_id, 'token', concat( $node.contentobject_id, '.', $node.contentobject_version ),
                          'severity', $ab_severity, 'title', $ab_map.title.content, 'message', $ab_map.message.content,
                          'dismissible', false(), 'link', $ab_link )
             dismissible=false()}
    <dl class="exp-ab-preview__facts">
        <dt>{'Show from'|i18n( 'extension/exp_announcement_banner' )}</dt>
        <dd>{if and( is_set( $ab_map.start_date ), $ab_map.start_date.has_content )}{$ab_map.start_date.content.timestamp|l10n( 'shortdatetime' )}{else}{'At once'|i18n( 'extension/exp_announcement_banner' )}{/if}</dd>
        <dt>{'Show until'|i18n( 'extension/exp_announcement_banner' )}</dt>
        <dd>{if and( is_set( $ab_map.end_date ), $ab_map.end_date.has_content )}{$ab_map.end_date.content.timestamp|l10n( 'shortdatetime' )}{else}{'Until removed'|i18n( 'extension/exp_announcement_banner' )}{/if}</dd>
        <dt>{'Siteaccesses'|i18n( 'extension/exp_announcement_banner' )}</dt>
        <dd>{if and( is_set( $ab_map.siteaccesses ), $ab_map.siteaccesses.has_content )}{$ab_map.siteaccesses.content|wash}{else}{'All'|i18n( 'extension/exp_announcement_banner' )}{/if}</dd>
        <dt>{'Pages'|i18n( 'extension/exp_announcement_banner' )}</dt>
        <dd>{if and( is_set( $ab_map.target_subtrees ), $ab_map.target_subtrees.has_content )}{foreach $ab_map.target_subtrees.content.relation_list as $ab_rel}{def $ab_obj = fetch( 'content', 'object', hash( 'object_id', $ab_rel.contentobject_id ) )}{if $ab_obj}<a href={$ab_obj.main_node.url_alias|ezurl}>{$ab_obj.name|wash}</a>{delimiter}, {/delimiter}{/if}{undef $ab_obj}{/foreach} {'and every page below'|i18n( 'extension/exp_announcement_banner' )}{else}{'Every page'|i18n( 'extension/exp_announcement_banner' )}{/if}</dd>
        <dt>{'Visitors may dismiss it'|i18n( 'extension/exp_announcement_banner' )}</dt>
        <dd>{if and( is_set( $ab_map.dismissible ), $ab_map.dismissible.data_int )}{'Yes'|i18n( 'extension/exp_announcement_banner' )}{else}{'No'|i18n( 'extension/exp_announcement_banner' )}{/if}</dd>
    </dl>
</article>
{undef $ab_map $ab_severities $ab_severity $ab_link}
