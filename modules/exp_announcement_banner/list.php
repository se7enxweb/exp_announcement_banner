<?php
/**
 * exp_announcement_banner/list: the live banners of this siteaccess (GET, JSON, cacheable until the next change).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */
$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( (string)$_SERVER['REQUEST_METHOD'] ) : 'GET';
if ( $method !== 'GET' && $method !== 'HEAD' )
{
    if ( !headers_sent() )
    {
        header( 'HTTP/1.1 405 Method Not Allowed' );
        header( 'Allow: GET, HEAD' );
        header( 'Content-Type: application/json; charset=utf-8' );
        header( 'Cache-Control: no-store' );
    }
    echo '{"error":"method"}';
    eZExecution::cleanExit();
}
$now = time();
expAnnouncementBanner::sendJSON( expAnnouncementBanner::answer( $now ), $now );
