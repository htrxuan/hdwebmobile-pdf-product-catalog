<?php

namespace htrxuan\hdcat;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Outputs a catalog as a standalone, print-ready HTML document that any browser can save
 * as PDF -- no PDF library is bundled.
 *
 * Two ways in:
 *  - store staff: admin-post.php?action=hdcat_view (manage_woocommerce + nonce);
 *  - customers: ?hdcat=<id>&key=<secret>, only when sharing is switched on for that
 *    catalog, compared with hash_equals(), and sent with noindex headers.
 * Only published, catalog-visible products are ever included (see HDCAT_Catalogs::products()).
 */
final class HDCAT_Render
{

    private static $instance = null;

    public static function get_instance()
    {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        add_action('admin_post_hdcat_view', array($this, 'admin_view'));
        add_action('template_redirect', array($this, 'public_view'), 1);
    }

    public static function admin_url_for($id, $print = true)
    {
        return wp_nonce_url(admin_url('admin-post.php?action=hdcat_view&catalog=' . rawurlencode($id) . ($print ? '&print=1' : '')), 'hdcat_view_' . $id);
    }

    public static function public_url_for($catalog)
    {
        return add_query_arg(array('hdcat' => $catalog['id'], 'key' => $catalog['key']), home_url('/'));
    }

    public function admin_view()
    {
        $id = isset($_GET['catalog']) ? sanitize_key(wp_unslash($_GET['catalog'])) : '';
        if (!current_user_can('manage_woocommerce') || !isset($_GET['_wpnonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), 'hdcat_view_' . $id)) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-pdf-product-catalog'));
        }
        $catalog = HDCAT_Catalogs::get($id);
        if (!$catalog) {
            wp_die(esc_html__('That catalog no longer exists.', 'hdwebmobile-pdf-product-catalog'));
        }
        self::output($catalog, !empty($_GET['print']));
    }

    public function public_view()
    {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- a read-only shared link authenticated by its secret key (hash_equals below), not a form submission.
        if (!isset($_GET['hdcat'], $_GET['key'])) {
            return;
        }
        $id  = sanitize_key(wp_unslash($_GET['hdcat']));
        $key = sanitize_text_field(wp_unslash($_GET['key']));
        // phpcs:enable
        $catalog = HDCAT_Catalogs::get($id);
        if (!$catalog || !$catalog['public'] || '' === $catalog['key'] || !hash_equals($catalog['key'], $key)) {
            status_header(404);
            nocache_headers();
            wp_die(esc_html__('This catalog is not available.', 'hdwebmobile-pdf-product-catalog'), '', array('response' => 404));
        }
        header('X-Robots-Tag: noindex, nofollow', true);
        self::output($catalog, false);
    }

    /**
     * @param array $catalog
     * @param bool  $auto_print Open the print dialog straight away.
     */
    public static function output($catalog, $auto_print)
    {
        nocache_headers();
        $groups = HDCAT_Catalogs::products($catalog);
        $count  = 0;
        foreach ($groups as $g) {
            $count += count($g);
        }
        $fields = array_flip($catalog['fields']);
        $logo   = '';
        $logo_id = (int) get_theme_mod('custom_logo');
        if ($logo_id) {
            $logo = wp_get_attachment_image_url($logo_id, 'medium');
        }
        if (!$logo) {
            $logo = get_site_icon_url(192);
        }

        // Version follows the file, so an updated stylesheet is never served from an old browser cache.
        wp_enqueue_style('hdcat-print', HDCAT_PLUGIN_URL . 'assets/css/hdcat-print.css', array(), HDCAT_VERSION . '.' . filemtime(HDCAT_PLUGIN_DIR . 'assets/css/hdcat-print.css'));
        $footer_text = $catalog['footer']; // Optional: no footer line unless the store owner sets one.
        // Plain text in a CSS string: drop anything that could end the string or the style element.
        $css_footer = str_replace(array('\\', '"', '<', '>', "\n", "\r"), array('', "'", '', '', ' ', ' '), wp_strip_all_tags($footer_text));
        wp_add_inline_style('hdcat-print', ':root{--hdcat-accent:' . sanitize_hex_color($catalog['accent']) . ';}' . ('' !== $css_footer ? '@page{@bottom-center{content:"' . $css_footer . '";font-size:9px;color:#787c82;}}' : ''));
        wp_enqueue_script('hdcat-print', HDCAT_PLUGIN_URL . 'assets/js/hdcat-print.js', array(), HDCAT_VERSION . '.' . filemtime(HDCAT_PLUGIN_DIR . 'assets/js/hdcat-print.js'), true);
        wp_localize_script('hdcat-print', 'hdcatPrint', array('auto' => $auto_print ? 1 : 0));

        ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta name="robots" content="noindex, nofollow" />
<title><?php echo esc_html($catalog['title']); ?></title>
<?php wp_print_styles('hdcat-print'); ?>
</head>
<body class="hdcat hdcat-<?php echo esc_attr($catalog['layout']); ?>">
<div class="hdcat-toolbar">
    <button type="button" class="hdcat-print-button"><?php esc_html_e('Save as PDF / Print', 'hdwebmobile-pdf-product-catalog'); ?></button>
    <span><?php
        /* translators: %d: number of products */
        echo esc_html(sprintf(_n('%d product', '%d products', $count, 'hdwebmobile-pdf-product-catalog'), $count));
        ?> &middot; <?php esc_html_e('In the print dialog, choose "Save as PDF" as the destination.', 'hdwebmobile-pdf-product-catalog'); ?></span>
</div>

<?php if ($catalog['cover']) : ?>
<section class="hdcat-cover">
    <?php if ($logo) : ?><img class="hdcat-logo" src="<?php echo esc_url($logo); ?>" alt="" /><?php endif; ?>
    <h1><?php echo esc_html($catalog['title']); ?></h1>
    <?php if ('' !== $catalog['subtitle']) : ?><p class="hdcat-subtitle"><?php echo esc_html($catalog['subtitle']); ?></p><?php endif; ?>
    <p class="hdcat-meta"><?php echo esc_html(get_bloginfo('name')); ?> &middot; <?php echo esc_html(wp_date(get_option('date_format'))); ?></p>
</section>
<?php endif; ?>

<?php if ($catalog['toc'] && count($groups) > 1) : ?>
<section class="hdcat-toc">
    <h2><?php esc_html_e('Contents', 'hdwebmobile-pdf-product-catalog'); ?></h2>
    <ol>
        <?php $n = 0; foreach ($groups as $name => $products) : $n++; ?>
            <li><a href="#hdcat-g<?php echo (int) $n; ?>"><?php echo esc_html($name); ?></a> <span>(<?php echo (int) count($products); ?>)</span></li>
        <?php endforeach; ?>
    </ol>
</section>
<?php endif; ?>

<main class="hdcat-body">
<?php if (!$count) : ?>
    <p><?php esc_html_e('No products match this catalog.', 'hdwebmobile-pdf-product-catalog'); ?></p>
<?php endif; ?>
<?php $n = 0; foreach ($groups as $name => $products) : $n++; ?>
    <section class="hdcat-group" id="hdcat-g<?php echo (int) $n; ?>">
        <?php if ('' !== $name) : ?><h2 class="hdcat-group-title"><?php echo esc_html($name); ?></h2><?php endif; ?>
        <div class="hdcat-items">
        <?php foreach ($products as $product) : ?>
            <article class="hdcat-item">
                <?php if (isset($fields['image'])) : ?>
                    <div class="hdcat-image"><?php
                        $src = wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail');
                        $src = $src ? $src : wc_placeholder_img_src('woocommerce_thumbnail');
                        ?><img src="<?php echo esc_url($src); ?>" alt="<?php echo esc_attr($product->get_name()); ?>" loading="eager" /></div>
                <?php endif; ?>
                <div class="hdcat-info">
                    <h3><a href="<?php echo esc_url($product->get_permalink()); ?>"><?php echo esc_html($product->get_name()); ?></a></h3>
                    <?php if (isset($fields['sku']) && $product->get_sku()) : ?>
                        <p class="hdcat-sku"><?php esc_html_e('SKU:', 'hdwebmobile-pdf-product-catalog'); ?> <?php echo esc_html($product->get_sku()); ?></p>
                    <?php endif; ?>
                    <?php if (isset($fields['excerpt']) && $product->get_short_description()) : ?>
                        <p class="hdcat-excerpt"><?php echo esc_html(wp_trim_words(wp_strip_all_tags($product->get_short_description()), 30)); ?></p>
                    <?php endif; ?>
                    <?php if (isset($fields['price'])) : ?>
                        <p class="hdcat-price"><?php echo wp_kses_post($product->get_price_html()); ?></p>
                    <?php endif; ?>
                    <?php if (isset($fields['stock'])) : ?>
                        <p class="hdcat-stock"><?php echo $product->is_in_stock() ? esc_html__('In stock', 'hdwebmobile-pdf-product-catalog') : esc_html__('Out of stock', 'hdwebmobile-pdf-product-catalog'); ?></p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>
</main>

<?php if ('' !== $footer_text) : ?><footer class="hdcat-footer"><?php echo esc_html($footer_text); ?></footer><?php endif; ?>
<?php wp_print_scripts('hdcat-print'); ?>
</body>
</html>
        <?php
        exit;
    }
}
