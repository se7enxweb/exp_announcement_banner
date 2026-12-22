<?php
/**
 * exp_announcement_banner tests that need no kernel and no database: severities, siteaccess names, safe links,
 * schedules, siteaccess and subtree targeting, ordering, cache lifetimes, the dismissal token, the public form and
 * the region injection. Run: php tests/run.php (exit 1 on a failure).
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

$root = dirname( __DIR__ );
require $root . '/classes/expannouncementbannerlist.php';
require $root . '/classes/expannouncementbannerinjector.php';

$fail = 0;
$n = 0;
function check( $name, $ok )
{
    global $fail, $n;
    $n++;
    if ( !$ok )
    {
        $fail++;
        echo "FAIL: $name\n";
    }
}

function banner( array $over = array() )
{
    return $over + array(
        'id' => 10, 'version' => 1, 'title' => 'Title', 'message' => 'Message', 'severity' => 'info',
        'dismissible' => true, 'start' => 0, 'end' => 0, 'siteaccesses' => array(), 'paths' => array(),
        'link_url' => '', 'link_text' => '',
    );
}

$L = 'expAnnouncementBannerList';

// severities: selection index, name, unknown
check( 'severity 0', $L::severity( 0 ) === 'info' );
check( 'severity 1', $L::severity( '1' ) === 'warning' );
check( 'severity array 2', $L::severity( array( 2 ) ) === 'critical' );
check( 'severity name', $L::severity( 'Critical' ) === 'critical' );
check( 'severity unknown', $L::severity( 'urgent' ) === 'info' );
check( 'severity empty selection', $L::severity( array() ) === 'info' );

// siteaccess names
check( 'siteaccess split', $L::siteAccessNames( "site, eng;ger\nsite" ) === array( 'site', 'eng', 'ger' ) );
check( 'siteaccess empty', $L::siteAccessNames( '  ' ) === array() );
check( 'siteaccess drops odd names', $L::siteAccessNames( 'ok bad/name <x>' ) === array( 'ok' ) );

// links
foreach ( array( 'https://example.org/x', 'http://example.org', '/about', '/', 'mailto:help@example.org' ) as $u )
    check( "safe url $u", $L::safeUrl( $u ) === $u );
foreach ( array( 'javascript:alert(1)', 'JAVASCRIPT:x', 'data:text/html,x', '//evil.example/x', 'about', "/a\nb", '/a b', '/\\evil', 'mailto:x' ) as $u )
    check( 'unsafe url ' . json_encode( $u ), $L::safeUrl( $u ) === '' );

// token changes with the version
check( 'token', $L::token( banner( array( 'id' => 5, 'version' => 3 ) ) ) === '5.3' );
check( 'token changes on edit', $L::token( banner( array( 'version' => 1 ) ) ) !== $L::token( banner( array( 'version' => 2 ) ) ) );

// schedule
$now = 1000000;
check( 'live without dates', $L::isLive( banner(), $now ) );
check( 'not yet started', !$L::isLive( banner( array( 'start' => $now + 1 ) ), $now ) );
check( 'starts exactly now', $L::isLive( banner( array( 'start' => $now ) ), $now ) );
check( 'ended (end exclusive)', !$L::isLive( banner( array( 'end' => $now ) ), $now ) );
check( 'ends later', $L::isLive( banner( array( 'end' => $now + 1 ) ), $now ) );

// siteaccess and path targeting
check( 'all siteaccesses', $L::isForSiteAccess( banner(), 'site' ) );
check( 'listed siteaccess', $L::isForSiteAccess( banner( array( 'siteaccesses' => array( 'eng' ) ) ), 'eng' ) );
check( 'other siteaccess', !$L::isForSiteAccess( banner( array( 'siteaccesses' => array( 'eng' ) ) ), 'ger' ) );
check( 'every page', $L::isForPath( banner(), '' ) );
check( 'below subtree', $L::isForPath( banner( array( 'paths' => array( '/1/2/64/' ) ) ), '/1/2/64/120/' ) );
check( 'the subtree itself', $L::isForPath( banner( array( 'paths' => array( '/1/2/64/' ) ) ), '/1/2/64/' ) );
check( 'not a prefix by number', !$L::isForPath( banner( array( 'paths' => array( '/1/2/6/' ) ) ), '/1/2/64/' ) );
check( 'outside subtree', !$L::isForPath( banner( array( 'paths' => array( '/1/2/64/' ) ) ), '/1/2/65/' ) );
check( 'no page path with targets', !$L::isForPath( banner( array( 'paths' => array( '/1/2/64/' ) ) ), '' ) );

// ordering: critical first, then latest start, then newest id; filtered by siteaccess and time
$all = array(
    banner( array( 'id' => 1, 'severity' => 'info', 'start' => 10 ) ),
    banner( array( 'id' => 2, 'severity' => 'critical' ) ),
    banner( array( 'id' => 3, 'severity' => 'warning', 'start' => 20 ) ),
    banner( array( 'id' => 4, 'severity' => 'info', 'start' => 30 ) ),
    banner( array( 'id' => 5, 'severity' => 'critical', 'siteaccesses' => array( 'other' ) ) ),
    banner( array( 'id' => 6, 'severity' => 'warning', 'start' => $now + 100 ) ),
    banner( array( 'id' => 7, 'severity' => 'warning', 'end' => $now - 1 ) ),
);
$ids = array();
foreach ( $L::live( $all, 'site', $now ) as $b )
    $ids[] = $b['id'];
check( 'order and filter ' . implode( ',', $ids ), $ids === array( 2, 3, 4, 1 ) );

// cache lifetime: cut to the next start or end of this siteaccess only
check( 'next change', $L::nextChange( $all, 'site', $now ) === $now + 100 );
check( 'next change ignores other siteaccess', $L::nextChange( array( banner( array( 'start' => $now + 5, 'siteaccesses' => array( 'other' ) ) ) ), 'site', $now ) === 0 );
check( 'next change picks end', $L::nextChange( array( banner( array( 'end' => $now + 7 ) ) ), 'site', $now ) === $now + 7 );
check( 'ttl plain', $L::ttl( 60, 0, $now ) === 60 );
check( 'ttl cut', $L::ttl( 60, $now + 5, $now ) === 5 );
check( 'ttl at least 1', $L::ttl( 0, 0, $now ) === 1 );

// public form
$p = $L::publicForm( banner( array( 'id' => 9, 'version' => 4, 'severity' => 2, 'message' => "a\r\nb",
                                     'link_url' => 'javascript:x', 'link_text' => 'x', 'paths' => array( '/1/2/' ) ) ) );
check( 'public token', $p['token'] === '9.4' );
check( 'public severity', $p['severity'] === 'critical' );
check( 'public newlines', $p['message'] === "a\nb" );
check( 'public drops unsafe link', $p['link'] === null );
check( 'public keys', array_keys( $p ) === array( 'id', 'token', 'severity', 'title', 'message', 'dismissible', 'link', 'paths', 'start', 'end' ) );
$p = $L::publicForm( banner( array( 'link_url' => '/status', 'link_text' => ' Status page ' ) ) );
check( 'public link', $p['link'] === array( 'url' => '/status', 'text' => 'Status page' ) );

// whole answer
$a = $L::answer( $all, 'site', $now, 60 );
check( 'answer count', count( $a['banners'] ) === 4 );
check( 'answer expires at next change', $a['expires'] === $now + 60 );
$a = $L::answer( array( banner( array( 'end' => $now + 3 ) ) ), 'site', $now, 60 );
check( 'answer expires at end', $a['expires'] === $now + 3 && $a['next_change'] === $now + 3 );

// region injection
$I = 'expAnnouncementBannerInjector';
$page = '<html><head></head><body class="x"><a href="#main">skip</a><main id="main">c</main></body></html>';
$region = '<div data-exp-announcements="/l"></div>';
$out = $I::insert( $page, $region );
check( 'inject at body start', strpos( $out, '<body class="x">' . "\n" . $region ) !== false );
$out = $I::insert( $page, $region, 'before-main' );
check( 'inject before main', strpos( $out, $region . '<main id="main">' ) !== false );
check( 'before-main falls back', strpos( $I::insert( '<body><p>x</p></body>', $region, 'before-main' ), "<body>\n" . $region ) !== false );
check( 'no second region', $I::insert( $out, $region ) === $out );
check( 'no body, untouched', $I::insert( '{"a":1}', $region ) === '{"a":1}' );
check( 'empty region, untouched', $I::insert( $page, '' ) === $page );

// the remembered node belongs to one request: a persistent worker must not carry it into the next one
$_SERVER['REQUEST_TIME_FLOAT'] = 1000.25;
$I::rememberNode( 42 );
check( 'node remembered in its request', $I::currentNodeId() === 42 );
$_SERVER['REQUEST_TIME_FLOAT'] = 1001.5;
check( 'node forgotten in the next request', $I::currentNodeId() === 0 );
$_SERVER['REQUEST_TIME_FLOAT'] = 1000.25;
check( 'node not restored for an earlier request', $I::currentNodeId() === 0 );

echo $fail ? "$fail of $n checks failed\nFAIL\n" : "$n checks\nPASS\n";
exit( $fail ? 1 : 0 );
