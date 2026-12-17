<?php
/**
 * Plugin Name: WPack Registre des actes en ligne
 * Description: Publish the official acts of French local authorities (délibérations, arrêtés, procès-verbaux, lists of deliberations) on their website, as required by the 2022 reform: full PDF, automatic publication timestamp, integrity fingerprint, searchable public register.
 * Author:      WPack
 * Author URI:  https://wpack.fr
 * Version:     1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wpack-registre-des-actes
 */

defined('ABSPATH') or die();

define('WPACK_ACTES_VERSION', '1.0.0');
define('WPACK_ACTES_FILE',    __FILE__);
define('WPACK_ACTES_DIR',     plugin_dir_path(__FILE__));
define('WPACK_ACTES_URL',     plugin_dir_url(__FILE__));
define('WPACK_ACTES_CPT',     'wpack_acte');

require_once WPACK_ACTES_DIR . 'includes/core.php';
require_once WPACK_ACTES_DIR . 'includes/admin.php';
require_once WPACK_ACTES_DIR . 'includes/settings.php';
require_once WPACK_ACTES_DIR . 'includes/front.php';

register_activation_hook(__FILE__, function () {
    wpack_actes_register_cpt();
    flush_rewrite_rules();
});

register_deactivation_hook(__FILE__, function () {
    flush_rewrite_rules();
});
