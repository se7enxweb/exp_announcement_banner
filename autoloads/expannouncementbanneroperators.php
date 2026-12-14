<?php
/**
 * File containing the expAnnouncementBannerOperators class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */

/**
 * Template operators:
 *
 *   exp_announcement_banners( $path )   the live banners of this siteaccess for a page with the path string $path
 *                                       (empty: only the banners meant for every page). Each item has id, token,
 *                                       severity, title, message, dismissible, link (url, text or null), paths.
 *   exp_announcement_banner_ttl()       seconds until the answer changes by itself: use it as a cache-block expiry
 *                                       when you draw banners on the server.
 *   exp_announcement_banner_path( $id ) the path string of node $id ("/1/2/64/"), empty when there is none.
 *
 * Example (server-side drawing, cached until the next banner starts or ends):
 *   {def $ab_path = exp_announcement_banner_path( $module_result.node_id )}
 *   {cache-block keys=array( $ab_path ) expiry=exp_announcement_banner_ttl()}
 *     {foreach exp_announcement_banners( $ab_path ) as $banner}...{/foreach}
 *   {/cache-block}
 */
class expAnnouncementBannerOperators
{
    /** @var string[] */
    protected $operators;

    public function __construct()
    {
        $this->operators = array( 'exp_announcement_banners', 'exp_announcement_banner_ttl', 'exp_announcement_banner_path' );
    }

    function operatorList()
    {
        return $this->operators;
    }

    function namedParameterPerOperator()
    {
        return true;
    }

    function namedParameterList()
    {
        return array(
            'exp_announcement_banners' => array( 'path' => array( 'type' => 'string', 'required' => false, 'default' => '' ) ),
            'exp_announcement_banner_ttl' => array(),
            'exp_announcement_banner_path' => array( 'node_id' => array( 'type' => 'integer', 'required' => false, 'default' => 0 ) ),
        );
    }

    function modify( $tpl, $operatorName, $operatorParameters, $rootNamespace, $currentNamespace, &$operatorValue, $namedParameters, $placement )
    {
        switch ( $operatorName )
        {
            case 'exp_announcement_banners':
                $operatorValue = expAnnouncementBanner::forPage( (string)$namedParameters['path'] );
                break;
            case 'exp_announcement_banner_ttl':
                $operatorValue = expAnnouncementBanner::ttl();
                break;
            case 'exp_announcement_banner_path':
                $operatorValue = expAnnouncementBanner::pathOfNode( $namedParameters['node_id'] );
                break;
        }
    }
}
