<?php
/**
 * File containing the expAnnouncementBanner class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */

/**
 * The kernel side of announcement banners: reads the banner objects, caches the answer per siteaccess, empties the
 * cache when a banner changes, and sends the JSON the browser script reads.
 *
 * The rules (who sees what, when, in which order) are in expAnnouncementBannerList, which works on plain arrays.
 *
 * Caching, in three layers:
 *  1. the answer per siteaccess is kept in var/<site>/cache/exp_announcement_banner/<siteaccess>.json through the
 *     cluster file handler, until [CacheSettings] MaxAge passes or a banner starts or ends, whichever comes first;
 *  2. the endpoint sends Cache-Control: public, max-age with the same remaining lifetime, so browsers, Velocity's
 *     response cache and any proxy may keep it exactly as long;
 *  3. the pages themselves carry only an empty region and the page's path: they stay in the view cache and the full
 *     page cache untouched when a banner is published, changed or expires.
 * Publishing, hiding, moving or removing content empties layer 1 at once (the content/* listeners in site.ini).
 */
class expAnnouncementBanner
{
    const INI = 'exp_announcement_banner.ini';

    /** Attribute identifiers of the content class the installer creates (bin/php/install.php) */
    const ATTR_TITLE = 'title';
    const ATTR_MESSAGE = 'message';
    const ATTR_SEVERITY = 'severity';
    const ATTR_DISMISSIBLE = 'dismissible';
    const ATTR_START = 'start_date';
    const ATTR_END = 'end_date';
    const ATTR_LINK = 'link';
    const ATTR_SITEACCESSES = 'siteaccesses';
    const ATTR_SUBTREES = 'target_subtrees';

    /**
     * @var array banners read in this request, per siteaccess. A persistent PHP worker (Velocity) serves many
     * requests in one process, so the list is kept for one request only: requestKey() names the request it belongs
     * to, and a new request starts from an empty list.
     */
    protected static $loaded = array();

    /** @var string|null the request $loaded belongs to, see requestKey() */
    protected static $loadedRequest = null;

    /**
     * The identity of the current request: its start time, which the kernel and Velocity set per request. Kernel
     * caches that must not outlive a request are keyed the same way.
     *
     * @return string
     */
    public static function requestKey()
    {
        return isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (string)$_SERVER['REQUEST_TIME_FLOAT'] : '';
    }

    /**
     * A setting of exp_announcement_banner.ini, or $default when it is not set.
     *
     * @param string $group
     * @param string $name
     * @param mixed $default
     * @return mixed
     */
    public static function setting( $group, $name, $default = null )
    {
        $ini = eZINI::instance( self::INI );
        return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
    }

    /** @return string the content class identifier of a banner */
    public static function classIdentifier()
    {
        return (string)self::setting( 'BannerSettings', 'ClassIdentifier', 'exp_announcement' );
    }

    /** @return string the name of the siteaccess of this request */
    public static function currentSiteAccess()
    {
        if ( isset( $GLOBALS['eZCurrentAccess']['name'] ) )
            return (string)$GLOBALS['eZCurrentAccess']['name'];
        $current = eZSiteAccess::current();
        return is_array( $current ) && isset( $current['name'] ) ? (string)$current['name'] : '';
    }

    /**
     * Every published, visible banner below [BannerSettings] RootNodeID, in the plain form of
     * expAnnouncementBannerList, read in the languages of the current siteaccess.
     *
     * Read without the visitor's permissions on purpose: the answer is shared by every visitor of the siteaccess, so
     * it may not depend on who asked first. A banner is public by nature; keep drafts as drafts, not as hidden nodes.
     *
     * @return array[]
     */
    public static function loadAll()
    {
        $siteAccess = self::currentSiteAccess();
        $request = self::requestKey();
        if ( self::$loadedRequest !== $request )
        {
            self::$loaded = array();
            self::$loadedRequest = $request;
        }
        if ( isset( self::$loaded[$siteAccess] ) )
            return self::$loaded[$siteAccess];

        $root = (int)self::setting( 'BannerSettings', 'RootNodeID', 1 );
        $limit = max( 1, (int)self::setting( 'BannerSettings', 'MaxBanners', 50 ) );
        $nodes = eZContentObjectTreeNode::subTreeByNodeID( array(
            'ClassFilterType' => 'include',
            'ClassFilterArray' => array( self::classIdentifier() ),
            'Limitation' => array(),
            'MainNodeOnly' => true,
            'IgnoreVisibility' => false,
            'SortBy' => array( 'published', false ),
            'Limit' => $limit,
            'LoadDataMap' => true,
        ), $root > 0 ? $root : 1 );

        $banners = array();
        foreach ( is_array( $nodes ) ? $nodes : array() as $node )
        {
            if ( (int)$node->attribute( 'is_invisible' ) || (int)$node->attribute( 'is_hidden' ) )
                continue;
            $banner = self::fromNode( $node );
            if ( $banner !== null )
                $banners[] = $banner;
        }
        return self::$loaded[$siteAccess] = $banners;
    }

    /**
     * The plain form of one banner node, or null when it has no title and no message.
     *
     * @param eZContentObjectTreeNode $node
     * @return array|null
     */
    public static function fromNode( eZContentObjectTreeNode $node )
    {
        $object = $node->object();
        if ( !$object instanceof eZContentObject )
            return null;
        $map = $node->dataMap();
        $get = function ( $identifier ) use ( $map ) {
            return isset( $map[$identifier] ) ? $map[$identifier] : null;
        };

        $title = $get( self::ATTR_TITLE ) ? trim( (string)$get( self::ATTR_TITLE )->attribute( 'data_text' ) ) : '';
        $message = $get( self::ATTR_MESSAGE ) ? trim( (string)$get( self::ATTR_MESSAGE )->attribute( 'data_text' ) ) : '';
        if ( $title === '' && $message === '' )
            return null;

        $severity = 'info';
        if ( $get( self::ATTR_SEVERITY ) )
            $severity = expAnnouncementBannerList::severity( $get( self::ATTR_SEVERITY )->content() );

        $dismissible = true;
        if ( $get( self::ATTR_DISMISSIBLE ) )
            $dismissible = (bool)$get( self::ATTR_DISMISSIBLE )->attribute( 'data_int' );
        if ( $severity === 'critical' && self::setting( 'BannerSettings', 'CriticalDismissible', 'enabled' ) !== 'enabled' )
            $dismissible = false;

        $linkUrl = '';
        $linkText = '';
        // content(), not hasContent(): the URL type reports no content once the link checker marks a URL invalid,
        // and a banner should not lose its link because a check failed once. safeUrl() decides what is drawn.
        if ( $get( self::ATTR_LINK ) && (int)$get( self::ATTR_LINK )->attribute( 'data_int' ) > 0 )
        {
            $linkUrl = (string)$get( self::ATTR_LINK )->content();
            $linkText = (string)$get( self::ATTR_LINK )->attribute( 'data_text' );
        }

        return array(
            'id' => (int)$object->attribute( 'id' ),
            'version' => (int)$object->attribute( 'current_version' ),
            'title' => $title,
            'message' => $message,
            'severity' => $severity,
            'dismissible' => $dismissible,
            'start' => $get( self::ATTR_START ) ? (int)$get( self::ATTR_START )->attribute( 'data_int' ) : 0,
            'end' => $get( self::ATTR_END ) ? (int)$get( self::ATTR_END )->attribute( 'data_int' ) : 0,
            'siteaccesses' => $get( self::ATTR_SITEACCESSES )
                ? expAnnouncementBannerList::siteAccessNames( $get( self::ATTR_SITEACCESSES )->attribute( 'data_text' ) ) : array(),
            'paths' => $get( self::ATTR_SUBTREES ) ? self::targetPaths( $get( self::ATTR_SUBTREES ) ) : array(),
            'link_url' => $linkUrl,
            'link_text' => $linkText,
        );
    }

    /**
     * The path strings of the subtrees an object relation list points at: the chosen location when the editor picked
     * one, else every location of the related object.
     *
     * @param eZContentObjectAttribute $attribute
     * @return string[]
     */
    public static function targetPaths( eZContentObjectAttribute $attribute )
    {
        $paths = array();
        $content = $attribute->content();
        $relations = is_array( $content ) && isset( $content['relation_list'] ) ? $content['relation_list'] : array();
        foreach ( $relations as $relation )
        {
            $nodes = array();
            if ( !empty( $relation['node_id'] ) )
            {
                $node = eZContentObjectTreeNode::fetch( (int)$relation['node_id'] );
                if ( $node instanceof eZContentObjectTreeNode )
                    $nodes[] = $node;
            }
            if ( !$nodes && !empty( $relation['contentobject_id'] ) )
            {
                $object = eZContentObject::fetch( (int)$relation['contentobject_id'] );
                if ( $object instanceof eZContentObject )
                    $nodes = $object->assignedNodes( false );
            }
            foreach ( $nodes as $node )
            {
                $path = is_array( $node ) ? $node['path_string'] : $node->attribute( 'path_string' );
                if ( $path )
                    $paths[$path] = (string)$path;
            }
        }
        return array_values( $paths );
    }

    /** @return string the cache file of a siteaccess */
    public static function cacheFile( $siteAccess )
    {
        $name = preg_replace( '/[^A-Za-z0-9_\-]/', '_', (string)$siteAccess );
        return eZSys::cacheDirectory() . '/exp_announcement_banner/' . ( $name === '' ? '_default' : $name ) . '.json';
    }

    /**
     * The answer for the current siteaccess at $now, from the cache when it is still good.
     *
     * @param int|null $now
     * @return array see expAnnouncementBannerList::answer()
     */
    public static function answer( $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $siteAccess = self::currentSiteAccess();
        $useCache = self::setting( 'CacheSettings', 'Cache', 'enabled' ) === 'enabled';
        $file = eZClusterFileHandler::instance( self::cacheFile( $siteAccess ) );
        if ( $useCache && $file->exists() )
        {
            $cached = json_decode( (string)$file->fetchContents(), true );
            if ( is_array( $cached ) && isset( $cached['expires'], $cached['banners'] ) && (int)$cached['expires'] > $now )
                return $cached;
        }
        $answer = expAnnouncementBannerList::answer( self::loadAll(), $siteAccess, $now,
                                                     (int)self::setting( 'CacheSettings', 'MaxAge', 60 ) );
        if ( $useCache )
            $file->storeContents( json_encode( $answer, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ), 'exp_announcement_banner', 'json' );
        return $answer;
    }

    /**
     * The live banners for a page of the current siteaccess (server-side rendering, template operator).
     *
     * @param string $pagePath the page's path string, empty for every page that is not a content node
     * @return array[]
     */
    public static function forPage( $pagePath )
    {
        $answer = self::answer();
        $list = array();
        foreach ( $answer['banners'] as $banner )
        {
            if ( expAnnouncementBannerList::isForPath( $banner, $pagePath ) )
                $list[] = $banner;
        }
        return $list;
    }

    /** @return int seconds the current answer stays good (for a cache-block expiry) */
    public static function ttl()
    {
        $answer = self::answer();
        return max( 1, (int)$answer['expires'] - time() );
    }

    /**
     * The path string of a content node, or an empty string.
     *
     * @param mixed $nodeId
     * @return string
     */
    public static function pathOfNode( $nodeId )
    {
        $nodeId = (int)$nodeId;
        if ( $nodeId <= 0 )
            return '';
        $node = eZContentObjectTreeNode::fetch( $nodeId, false, false );
        return is_array( $node ) && isset( $node['path_string'] ) ? (string)$node['path_string'] : '';
    }

    /**
     * Empties the cached answers of every siteaccess. Called by the content listeners and by bin/php/install.php.
     *
     * @return int the number of cache files removed
     */
    public static function clearCache()
    {
        $names = (array)eZINI::instance()->variable( 'SiteAccessSettings', 'AvailableSiteAccessList' );
        $names[] = self::currentSiteAccess();
        $removed = 0;
        foreach ( array_unique( $names ) as $name )
        {
            $file = eZClusterFileHandler::instance( self::cacheFile( $name ) );
            if ( $file->exists() )
            {
                $file->purge();
                $removed++;
            }
        }
        self::$loaded = array();
        return $removed;
    }

    /**
     * content/publish listener: a published banner empties the cache.
     *
     * @param int $objectId
     * @param int $version
     */
    public static function onPublish( $objectId, $version = null )
    {
        $object = eZContentObject::fetch( (int)$objectId );
        if ( $object instanceof eZContentObject && $object->attribute( 'class_identifier' ) === self::classIdentifier() )
            self::clearCache();
    }

    /**
     * content/hide, content/move and content/remove listener: hiding, moving or removing a folder can hide or remove
     * banners below it, and finding out would cost more than starting over, so the cache is emptied.
     */
    public static function onTreeChange()
    {
        self::clearCache();
    }

    /**
     * Sends the answer as JSON and ends the request.
     *
     * @param array $answer
     * @param int $now
     */
    public static function sendJSON( array $answer, $now = null )
    {
        $now = $now === null ? time() : (int)$now;
        $maxAge = max( 0, (int)$answer['expires'] - $now );
        $body = json_encode( array(
            'now' => $now,
            'expires' => (int)$answer['expires'],
            'banners' => $answer['banners'],
        ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        // The ETag covers the banners only: "now" changes every second and would make every answer new
        $etag = '"' . md5( (string)json_encode( $answer['banners'] ) ) . '"';
        if ( !headers_sent() )
        {
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'X-Content-Type-Options: nosniff' );
            header( 'Cache-Control: public, max-age=' . $maxAge );
            header( 'Expires: ' . gmdate( 'D, d M Y H:i:s', $now + $maxAge ) . ' GMT' );
            header( 'ETag: ' . $etag );
            header( 'Vary: Accept-Encoding' );
            $match = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( (string)$_SERVER['HTTP_IF_NONE_MATCH'] ) : '';
            if ( $match !== '' && $match === $etag )
            {
                header( 'HTTP/1.1 304 Not Modified' );
                eZExecution::cleanExit();
            }
        }
        echo $body;
        eZExecution::cleanExit();
    }
}
