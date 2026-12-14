<?php
/**
 * Registers the template operators of exp_announcement_banner.
 *
 * @copyright Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.
 * @license GNU General Public License v2.0 (or any later version), see LICENSE
 * @package exp_announcement_banner
 */

$eZTemplateOperatorArray = array();
$eZTemplateOperatorArray[] = array(
    'script' => 'extension/exp_announcement_banner/autoloads/expannouncementbanneroperators.php',
    'class' => 'expAnnouncementBannerOperators',
    'operator_names' => array( 'exp_announcement_banners', 'exp_announcement_banner_ttl', 'exp_announcement_banner_path' ),
);
