<?php
/**
 * File containing the expAnnouncementBannerInjector class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */

/**
 * Puts the announcement region into pages whose pagelayout does not include it, through the kernel's
 * response/output filter. For designs you cannot or do not want to edit (a theme installed by Composer, a design
 * shared by several sites).
 *
 * On by default ([RegionSettings] AutoInject=enabled; disabled switches it off). It leaves a page alone when
 *  - the page already has a region (the pagelayout includes design:exp_announcement_banner/region.tpl),
 *  - the response is not HTML, or has no <body> tag,
 *  - the siteaccess asks for a login (an administration), unless it is listed in AutoInjectSiteAccessList[],
 *  - AutoInjectSiteAccessList[] is not empty and does not list the siteaccess.
 */
class expAnnouncementBannerInjector
{
    /** The attribute every region carries; its presence means "already there" */
    const MARKER = 'data-exp-announcements';

    /** @var int the node content/view showed in this request (rememberNode()), 0 when none */
    protected static $nodeId = 0;

    /**
     * @var string|null the request $nodeId was remembered in. A persistent PHP worker (Velocity) serves many
     * requests in one process; a request that never passes content/view (a module view, a search page) must not
     * inherit the node of an earlier request, or subtree-targeted banners would follow the wrong page.
     */
    protected static $nodeRequest = null;

    /**
     * content/view filter: remembers the node the request shows, for the region's page path. The template variable
     * module_result is not reliably there any more when the response/output filter runs, the content/view filter
     * always is (it runs before the view cache is read, so cached views count too). Returns the node id unchanged.
     *
     * @param int $nodeId
     * @return int
     */
    public static function rememberNode( $nodeId )
    {
        self::$nodeId = (int)$nodeId;
        self::$nodeRequest = self::requestKey();
        return $nodeId;
    }

    /** @return int the node remembered by rememberNode() in this request, 0 when none */
    public static function currentNodeId()
    {
        if ( self::$nodeRequest !== self::requestKey() )
        {
            self::$nodeId = 0;
            self::$nodeRequest = null;
        }
        return self::$nodeId;
    }

    /**
     * The identity of the current request, its start time (see expAnnouncementBanner::requestKey()). Kept here too
     * so this class works without the other one loaded.
     *
     * @return string
     */
    protected static function requestKey()
    {
        return isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '';
    }

    /**
     * response/output filter.
     *
     * @param string $html the whole page
     * @return string the page, with the region when it belongs there
     */
    public static function output( $html )
    {
        if ( !is_string( $html ) || expAnnouncementBanner::setting( 'RegionSettings', 'AutoInject', 'enabled' ) !== 'enabled' )
            return $html;
        if ( stripos( $html, self::MARKER ) !== false || stripos( $html, '<body' ) === false )
            return $html;
        if ( !self::isHtmlResponse() || !self::siteAccessWanted( expAnnouncementBanner::currentSiteAccess() ) )
            return $html;
        $region = '';
        try
        {
            $tpl = eZTemplate::factory();
            $tpl->setVariable( 'exp_ab_injected', true );
            $tpl->setVariable( 'exp_ab_node_id', self::currentNodeId() );
            $region = (string)$tpl->fetch( 'design:exp_announcement_banner/region.tpl' );
        }
        catch ( Exception $e )
        {
            eZDebug::writeError( 'The announcement region could not be drawn: ' . $e->getMessage(), __METHOD__ );
            return $html;
        }
        return self::insert( $html, $region, (string)expAnnouncementBanner::setting( 'RegionSettings', 'AutoInjectPosition', 'body-start' ) );
    }

    /**
     * Puts $region into $html: right after <body ...> ("body-start") or right before the first <main ...>
     * ("before-main", falling back to body-start). Pure string work, tested in tests/run.php.
     *
     * @param string $html
     * @param string $region
     * @param string $position
     * @return string
     */
    public static function insert( $html, $region, $position = 'body-start' )
    {
        if ( $region === '' || stripos( $html, self::MARKER ) !== false )
            return $html;
        if ( $position === 'before-main' && preg_match( '/<main\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) )
            return substr( $html, 0, $m[0][1] ) . $region . substr( $html, $m[0][1] );
        if ( !preg_match( '/<body\b[^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE ) )
            return $html;
        $at = $m[0][1] + strlen( $m[0][0] );
        return substr( $html, 0, $at ) . "\n" . $region . substr( $html, $at );
    }

    /** @return bool whether the response is HTML (no Content-Type header sent yet counts as HTML) */
    public static function isHtmlResponse()
    {
        foreach ( headers_list() as $header )
        {
            if ( stripos( $header, 'content-type:' ) === 0 )
                return stripos( $header, 'html' ) !== false;
        }
        return true;
    }

    /**
     * @param string $siteAccess
     * @return bool whether the region is wanted in this siteaccess
     */
    public static function siteAccessWanted( $siteAccess )
    {
        $list = array_filter( (array)expAnnouncementBanner::setting( 'RegionSettings', 'AutoInjectSiteAccessList', array() ) );
        if ( $list )
            return in_array( $siteAccess, $list, true );
        return eZINI::instance()->variable( 'SiteAccessSettings', 'RequireUserLogin' ) !== 'true';
    }
}
