<?php
/**
 * exp_announcement_banner module: the JSON list of live banners for the browser script.
 * The view needs no policy (site.ini [RoleSettings] PolicyOmitList[]), so anonymous visitors read it.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */
$Module = array( 'name' => 'exp_announcement_banner', 'variable_params' => false );

$ViewList = array();
$ViewList['list'] = array( 'script' => 'list.php', 'params' => array() );

$FunctionList = array();
