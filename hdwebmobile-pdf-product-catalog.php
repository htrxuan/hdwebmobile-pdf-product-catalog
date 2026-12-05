<?php

/**
 * Plugin Name: HDWebmobile PDF Product Catalog
 * Plugin URI: https://hdwebmobile.com/plugins/hdwebmobile-pdf-product-catalog/
 * Description: Build printable product catalogs and price lists from your WooCommerce products and save them as PDF from any browser.
 * Version: 1.0.0
 * Author: htrxuan - Han Tran
 * Author URI: https://hdwebmobile.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: hdwebmobile-pdf-product-catalog
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * Requires PHP: 7.4
 * Requires at least: 6.4
 */

namespace htrxuan\hdcat;

if (!defined('ABSPATH')) {
    exit;
}

define('HDCAT_VERSION', '1.0.0');
define('HDCAT_PLUGIN_FILE', __FILE__);
define('HDCAT_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('HDCAT_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once HDCAT_PLUGIN_DIR . 'includes/class-hdcat-activator.php';

register_activation_hook(__FILE__, array(HDCAT_Activator::class, 'activate'));

add_action('before_woocommerce_init', function () {
    if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', HDCAT_PLUGIN_FILE, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', HDCAT_PLUGIN_FILE, true);
    }
});

add_action('plugins_loaded', function () {
    require_once HDCAT_PLUGIN_DIR . 'includes/class-hdcat-core.php';
    HDCAT_Core::get_instance();
});

add_filter('plugin_action_links_' . plugin_basename(__FILE__), function ($links) {
    $donate_link = '<a href="https://paypal.me/htrxuan/20" target="_blank" rel="noopener noreferrer">' . esc_html__('Donate', 'hdwebmobile-pdf-product-catalog') . '</a>';
    array_unshift($links, $donate_link);
    return $links;
});
