{* One banner, drawn on the server (server.tpl, full.tpl). The same markup the browser script
   builds, so one stylesheet serves both. Parameters:
     $banner       an item of exp_announcement_banners(): id, token, severity, title, message, dismissible, link
     $dismissible  optional, false draws no dismiss button (full.tpl's preview) *}
{if is_set( $dismissible )|not}{def $dismissible = $banner.dismissible}{/if}
{def $ab_labels = hash( 'info', 'Information'|i18n( 'extension/exp_announcement_banner' ),
                        'warning', 'Warning'|i18n( 'extension/exp_announcement_banner' ),
                        'critical', 'Critical'|i18n( 'extension/exp_announcement_banner' ) )}
<div class="exp-ab exp-ab--{$banner.severity|wash}" data-id="{$banner.id|wash}" data-token="{$banner.token|wash}"{if eq( $banner.severity, 'critical' )} role="alert"{/if}>
    <span class="exp-ab__icon" aria-hidden="true"></span>
    <div class="exp-ab__body">
        <p class="exp-ab__heading"><span class="exp-ab__label">{$ab_labels[$banner.severity]|wash}:</span> <strong class="exp-ab__title">{$banner.title|wash}</strong></p>
        <p class="exp-ab__message">{$banner.message|wash|nl2br}</p>
        {if $banner.link}<p class="exp-ab__more"><a class="exp-ab__link" href="{$banner.link.url|wash}">{if $banner.link.text|trim|ne( '' )}{$banner.link.text|wash}{else}{'Read more'|i18n( 'extension/exp_announcement_banner' )|wash}{/if}</a></p>{/if}
    </div>
    {if $dismissible}
    <button type="button" class="exp-ab__close" aria-label="{'Dismiss announcement'|i18n( 'extension/exp_announcement_banner' )|wash}: {$banner.title|wash}"><span aria-hidden="true">&times;</span></button>
    {/if}
</div>
{undef $ab_labels}
