#!/usr/bin/env php
<?php
/**
 * Installs the content class "Announcement banner" (exp_announcement) and, with --folder-parent, a folder for the
 * banners. Idempotent; --dry-run reports only; --clear-cache empties the cached banner lists. Ends with PASS or FAIL.
 *
 *   ./console ext:exp_announcement_banner:install --dry-run
 *   ./console ext:exp_announcement_banner:install --folder-parent=43 --folder-name="Announcements"
 *   php extension/exp_announcement_banner/bin/php/install.php --clear-cache
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */

require 'autoload.php';

$cli = eZCLI::instance();
$script = eZScript::instance( array( 'description' => 'exp_announcement_banner: install the content class of announcement banners',
                                     'use-session' => false, 'use-modules' => true, 'use-extensions' => true ) );
$script->startup();
$options = $script->getOptions( '[dry-run][folder-parent:][folder-name:][admin-user:][clear-cache]', '',
    array( 'dry-run' => 'Report only, change nothing',
           'folder-parent' => 'Also create a folder for the banners below this node id (e.g. 43, Media)',
           'folder-name' => 'Name of that folder (default "Announcements")',
           'admin-user' => 'Login of the user who owns what is created (default: admin)',
           'clear-cache' => 'Only empty the cached banner lists of every siteaccess' ) );
$script->initialize();

if ( $options['clear-cache'] )
{
    $removed = expAnnouncementBanner::clearCache();
    $cli->output( "DONE  removed $removed cached banner list(s)" );
    $cli->output( 'PASS' );
    $script->shutdown( 0 );
}

$login = $options['admin-user'] ? (string)$options['admin-user'] : 'admin';
$user = eZUser::fetchByName( $login );
if ( !$user instanceof eZUser )
{
    $cli->output( "FAIL  no user \"$login\" (use --admin-user)" );
    $script->shutdown( 1 );
}
eZUser::setCurrentlyLoggedInUser( $user, $user->attribute( 'contentobject_id' ) );

$installer = new expAnnouncementBannerInstaller( (bool)$options['dry-run'], (int)$user->attribute( 'contentobject_id' ),
    function ( $line ) use ( $cli ) { $cli->output( $line ); } );
$installer->installClass();
if ( $options['folder-parent'] )
    $installer->installFolder( (int)$options['folder-parent'], $options['folder-name'] ? (string)$options['folder-name'] : 'Announcements' );
if ( !$options['dry-run'] )
    expAnnouncementBanner::clearCache();

$cli->output( $installer->failed ? 'FAIL' : 'PASS' );
$script->shutdown( $installer->failed ? 1 : 0 );
