<?php
/**
 * File containing the expAnnouncementBannerList class.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */

/**
 * The rules that decide which announcements a visitor gets, as plain functions over plain arrays.
 *
 * Nothing here reads the database, the settings or the clock on its own: the caller passes everything in. That keeps
 * the rules testable without a kernel (tests/run.php) and makes the cached answer of the endpoint a pure function of
 * (banners, siteaccess, now).
 *
 * A banner, as this class sees it, is an array with the keys
 *   id (int), version (int), title, message, severity ('info'|'warning'|'critical'), dismissible (bool),
 *   start (int, 0 = no start), end (int, 0 = no end), siteaccesses (string[], empty = every siteaccess),
 *   paths (string[] path strings like "/1/2/64/", empty = every page), link_url, link_text.
 */
class expAnnouncementBannerList
{
    /** Severities from the least to the most urgent; the index is the rank used for sorting */
    public static $severities = array( 'info', 'warning', 'critical' );

    /**
     * The severity name for a stored value: an ezselection index (0, 1, 2) or a name. Anything unknown is "info",
     * so a banner never disappears because an option was renamed.
     *
     * @param mixed $value
     * @return string
     */
    public static function severity( $value )
    {
        if ( is_array( $value ) )
            $value = count( $value ) ? reset( $value ) : 0;
        if ( is_numeric( $value ) && isset( self::$severities[(int)$value] ) )
            return self::$severities[(int)$value];
        $value = strtolower( trim( (string)$value ) );
        return in_array( $value, self::$severities, true ) ? $value : 'info';
    }

    /**
     * Splits the editor's siteaccess field ("site, eng ger") into names. Empty means every siteaccess.
     *
     * @param string $text
     * @return string[]
     */
    public static function siteAccessNames( $text )
    {
        $names = array();
        foreach ( preg_split( '/[\s,;]+/', (string)$text ) as $name )
        {
            $name = trim( $name );
            if ( $name !== '' && preg_match( '/^[A-Za-z0-9_\-]+$/', $name ) )
                $names[$name] = $name;
        }
        return array_values( $names );
    }

    /**
     * A link target the banner may carry: an absolute http(s) URL, a path of this site ("/about") or a mailto:.
     * Everything else (javascript:, data:, protocol-relative "//host") gives an empty string, and no link is drawn.
     *
     * @param string $url
     * @return string
     */
    public static function safeUrl( $url )
    {
        $url = trim( (string)$url );
        if ( $url === '' || preg_match( '/[\x00-\x1f\x7f\s]/', $url ) )
            return '';
        if ( preg_match( '#^https?://[^/\s]+#i', $url ) )
            return $url;
        if ( $url[0] === '/' && ( strlen( $url ) === 1 || $url[1] !== '/' ) && strpos( $url, '\\' ) === false )
            return $url;
        if ( preg_match( '/^mailto:[^@\s]+@[^@\s]+$/i', $url ) )
            return $url;
        return '';
    }

    /**
     * The value a visitor's browser stores when the banner is dismissed. It changes with every published version,
     * so an edited banner shows again to everyone who had closed the earlier one.
     *
     * @param array $banner
     * @return string
     */
    public static function token( array $banner )
    {
        return (int)$banner['id'] . '.' . (int)$banner['version'];
    }

    /**
     * Whether the banner is live at $now: started (or no start) and not ended (or no end). The end is exclusive.
     *
     * @param array $banner
     * @param int $now
     * @return bool
     */
    public static function isLive( array $banner, $now )
    {
        $start = (int)$banner['start'];
        $end = (int)$banner['end'];
        if ( $start > 0 && $now < $start )
            return false;
        if ( $end > 0 && $now >= $end )
            return false;
        return true;
    }

    /**
     * Whether the banner is meant for the siteaccess.
     *
     * @param array $banner
     * @param string $siteAccess
     * @return bool
     */
    public static function isForSiteAccess( array $banner, $siteAccess )
    {
        return empty( $banner['siteaccesses'] ) || in_array( (string)$siteAccess, $banner['siteaccesses'], true );
    }

    /**
     * Whether a page with the path string $pagePath ("/1/2/64/120/") is inside one of the banner's subtrees.
     * Used by the server-side rendering; the browser does the same test in exp_announcement_banner.js.
     *
     * @param array $banner
     * @param string $pagePath empty when the page is not a content node
     * @return bool
     */
    public static function isForPath( array $banner, $pagePath )
    {
        if ( empty( $banner['paths'] ) )
            return true;
        $pagePath = (string)$pagePath;
        if ( $pagePath === '' )
            return false;
        foreach ( $banner['paths'] as $path )
        {
            if ( $path !== '' && strpos( $pagePath, $path ) === 0 )
                return true;
        }
        return false;
    }

    /**
     * The banners of a siteaccess that are live at $now, most urgent first, then the most recently started, then the
     * newest object.
     *
     * @param array[] $banners
     * @param string $siteAccess
     * @param int $now
     * @return array[]
     */
    public static function live( array $banners, $siteAccess, $now )
    {
        $live = array();
        foreach ( $banners as $banner )
        {
            if ( self::isForSiteAccess( $banner, $siteAccess ) && self::isLive( $banner, $now ) )
                $live[] = $banner;
        }
        $rank = array_flip( self::$severities );
        usort( $live, function ( $a, $b ) use ( $rank ) {
            $r = $rank[$b['severity']] - $rank[$a['severity']];
            if ( $r !== 0 )
                return $r;
            $s = (int)$b['start'] - (int)$a['start'];
            if ( $s !== 0 )
                return $s;
            return (int)$b['id'] - (int)$a['id'];
        } );
        return $live;
    }

    /**
     * The next moment after $now at which the answer for the siteaccess changes by itself (a banner starts or ends),
     * or 0 when none is scheduled. Caches must not outlive it.
     *
     * @param array[] $banners
     * @param string $siteAccess
     * @param int $now
     * @return int
     */
    public static function nextChange( array $banners, $siteAccess, $now )
    {
        $next = 0;
        foreach ( $banners as $banner )
        {
            if ( !self::isForSiteAccess( $banner, $siteAccess ) )
                continue;
            foreach ( array( (int)$banner['start'], (int)$banner['end'] ) as $moment )
            {
                if ( $moment > $now && ( $next === 0 || $moment < $next ) )
                    $next = $moment;
            }
        }
        return $next;
    }

    /**
     * Seconds an answer computed at $now may be cached: $maxAge, cut to the next scheduled change, at least 1.
     *
     * @param int $maxAge
     * @param int $nextChange 0 when nothing is scheduled
     * @param int $now
     * @return int
     */
    public static function ttl( $maxAge, $nextChange, $now )
    {
        $ttl = max( 1, (int)$maxAge );
        if ( $nextChange > 0 )
            $ttl = min( $ttl, max( 1, $nextChange - $now ) );
        return $ttl;
    }

    /**
     * The public form of a live banner, as the JSON endpoint sends it and the template operator returns it.
     * Only what a visitor may see: no owner, no section, no internal ids beyond the object id.
     *
     * @param array $banner
     * @return array
     */
    public static function publicForm( array $banner )
    {
        $url = self::safeUrl( isset( $banner['link_url'] ) ? $banner['link_url'] : '' );
        $text = trim( isset( $banner['link_text'] ) ? (string)$banner['link_text'] : '' );
        return array(
            'id' => (int)$banner['id'],
            'token' => self::token( $banner ),
            'severity' => self::severity( $banner['severity'] ),
            'title' => trim( (string)$banner['title'] ),
            'message' => trim( str_replace( array( "\r\n", "\r" ), "\n", (string)$banner['message'] ) ),
            'dismissible' => (bool)$banner['dismissible'],
            'link' => $url === '' ? null : array( 'url' => $url, 'text' => $text ),
            'paths' => array_values( array_map( 'strval', isset( $banner['paths'] ) ? $banner['paths'] : array() ) ),
            'start' => (int)$banner['start'],
            'end' => (int)$banner['end'],
        );
    }

    /**
     * The whole answer for a siteaccess at $now: the live banners in their public form, the server time and how
     * long the answer is good for.
     *
     * @param array[] $banners every banner of the installation (any siteaccess, any date)
     * @param string $siteAccess
     * @param int $now
     * @param int $maxAge the configured cache lifetime in seconds
     * @return array
     */
    public static function answer( array $banners, $siteAccess, $now, $maxAge )
    {
        $items = array();
        foreach ( self::live( $banners, $siteAccess, $now ) as $banner )
            $items[] = self::publicForm( $banner );
        $next = self::nextChange( $banners, $siteAccess, $now );
        $ttl = self::ttl( $maxAge, $next, $now );
        return array(
            'siteaccess' => (string)$siteAccess,
            'now' => (int)$now,
            'expires' => (int)$now + $ttl,
            'next_change' => $next,
            'banners' => $items,
        );
    }
}
