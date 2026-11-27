<?php

namespace htrxuan\hdcat;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The "PDF Catalogs" hub tab. The admin_post handlers are the only write paths; each checks
 * manage_woocommerce and a nonce before reading input, and HDCAT_Catalogs validates every
 * value.
 */
class HDCAT_Admin
{

    const NONCE_SAVE   = 'hdcat_save_catalog';
    const NONCE_DELETE = 'hdcat_delete_catalog';
    const TAB          = 'pdf-catalogs';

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
        require_once HDCAT_PLUGIN_DIR . 'includes/class-hdcat-hub.php';
        add_filter('hdwebmobile_hub_tabs', array($this, 'register_hub_tabs'));
        add_action('admin_post_hdcat_save_catalog', array($this, 'handle_save'));
        add_action('admin_post_hdcat_delete_catalog', array($this, 'handle_delete'));
    }

    public function register_hub_tabs($tabs)
    {
        $tabs[self::TAB] = array(
            'label'  => __('PDF Catalogs', 'hdwebmobile-pdf-product-catalog'),
            'order'  => 175,
            'render' => array($this, 'render_page'),
        );
        return $tabs;
    }

    private static function page_url($args = array())
    {
        return add_query_arg($args, admin_url('admin.php?page=hdwebmobile&tab=' . self::TAB));
    }

    private static function finish($type, $message, $args = array())
    {
        set_transient('hdcat_notice_' . get_current_user_id(), array('type' => $type, 'message' => $message), 60);
        wp_safe_redirect(self::page_url($args));
        exit;
    }

    public function handle_save()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-pdf-product-catalog'));
        }
        if (!isset($_POST['hdcat_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hdcat_nonce'])), self::NONCE_SAVE)) {
            wp_die(esc_html__('Security check failed. Please try again.', 'hdwebmobile-pdf-product-catalog'));
        }
        $id    = isset($_POST['catalog_id']) ? sanitize_key(wp_unslash($_POST['catalog_id'])) : '';
        $input = array();
        foreach (array('title', 'subtitle', 'layout', 'orderby', 'accent', 'footer') as $key) {
            $input[$key] = isset($_POST[$key]) ? sanitize_text_field(wp_unslash($_POST[$key])) : '';
        }
        foreach (array('out_of_stock', 'cover', 'toc', 'public', 'new_key') as $key) {
            $input[$key] = !empty($_POST[$key]);
        }
        $input['categories'] = isset($_POST['categories']) && is_array($_POST['categories']) ? array_map('absint', wp_unslash($_POST['categories'])) : array();
        $input['fields']     = isset($_POST['fields']) && is_array($_POST['fields']) ? array_map('sanitize_key', wp_unslash($_POST['fields'])) : array();

        $result = HDCAT_Catalogs::save($input, $id);
        if (is_wp_error($result)) {
            self::finish('error', $result->get_error_message(), '' !== $id ? array('edit' => $id) : array('add' => 1));
        }
        self::finish('success', __('Catalog saved.', 'hdwebmobile-pdf-product-catalog'));
    }

    public function handle_delete()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-pdf-product-catalog'));
        }
        if (!isset($_POST['hdcat_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['hdcat_nonce'])), self::NONCE_DELETE)) {
            wp_die(esc_html__('Security check failed. Please try again.', 'hdwebmobile-pdf-product-catalog'));
        }
        $id = isset($_POST['catalog_id']) ? sanitize_key(wp_unslash($_POST['catalog_id'])) : '';
        HDCAT_Catalogs::delete($id);
        self::finish('success', __('Catalog deleted. Its shared link no longer works.', 'hdwebmobile-pdf-product-catalog'));
    }

    public function render_page()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to do this.', 'hdwebmobile-pdf-product-catalog'));
        }
        $notice = get_transient('hdcat_notice_' . get_current_user_id());
        if ($notice) {
            delete_transient('hdcat_notice_' . get_current_user_id());
            printf('<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', 'error' === $notice['type'] ? 'error' : 'success', esc_html($notice['message']));
        }
        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only screen switches; writes go through nonce-checked admin_post handlers.
        $edit = isset($_GET['edit']) ? sanitize_key(wp_unslash($_GET['edit'])) : '';
        $add  = !empty($_GET['add']);
        // phpcs:enable
        if ($add || ('' !== $edit && HDCAT_Catalogs::get($edit))) {
            $this->render_form($add ? null : HDCAT_Catalogs::get($edit));
            return;
        }
        $this->render_list();
    }

    private function render_list()
    {
        $catalogs = HDCAT_Catalogs::all();
        ?>
        <p><?php esc_html_e('Build printable catalogs and price lists from your products. "Open as PDF" shows the catalog and opens your browser\'s print dialog: choose "Save as PDF" to download it. No PDF software is needed on your server.', 'hdwebmobile-pdf-product-catalog'); ?></p>
        <p><a class="button button-primary" href="<?php echo esc_url(self::page_url(array('add' => 1))); ?>"><?php esc_html_e('Add catalog', 'hdwebmobile-pdf-product-catalog'); ?></a></p>
        <table class="widefat striped" style="max-width:1000px;">
            <thead><tr>
                <th><?php esc_html_e('Catalog', 'hdwebmobile-pdf-product-catalog'); ?></th>
                <th><?php esc_html_e('Products', 'hdwebmobile-pdf-product-catalog'); ?></th>
                <th><?php esc_html_e('Shared link', 'hdwebmobile-pdf-product-catalog'); ?></th>
                <th></th>
            </tr></thead>
            <tbody>
            <?php if (!$catalogs) : ?>
                <tr><td colspan="4"><?php esc_html_e('No catalogs yet.', 'hdwebmobile-pdf-product-catalog'); ?></td></tr>
            <?php endif; ?>
            <?php foreach ($catalogs as $id => $c) : ?>
                <?php
                $count = 0;
                foreach (HDCAT_Catalogs::products($c) as $g) {
                    $count += count($g);
                }
                ?>
                <tr>
                    <td><strong><?php echo esc_html($c['title']); ?></strong><?php echo '' !== $c['subtitle'] ? '<br /><span class="description">' . esc_html($c['subtitle']) . '</span>' : ''; ?></td>
                    <td><?php echo (int) $count; ?></td>
                    <td>
                        <?php if ($c['public']) : ?>
                            <input type="text" readonly value="<?php echo esc_attr(HDCAT_Render::public_url_for($c)); ?>" style="width:100%;max-width:340px;" onclick="this.select();" />
                        <?php else : ?>
                            <span class="description"><?php esc_html_e('Off', 'hdwebmobile-pdf-product-catalog'); ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                        <a class="button button-primary button-small" target="_blank" rel="noopener" href="<?php echo esc_url(HDCAT_Render::admin_url_for($id)); ?>"><?php esc_html_e('Open as PDF', 'hdwebmobile-pdf-product-catalog'); ?></a>
                        <a class="button button-small" target="_blank" rel="noopener" href="<?php echo esc_url(HDCAT_Render::admin_url_for($id, false)); ?>"><?php esc_html_e('Preview', 'hdwebmobile-pdf-product-catalog'); ?></a>
                        <a class="button button-small" href="<?php echo esc_url(self::page_url(array('edit' => $id))); ?>"><?php esc_html_e('Edit', 'hdwebmobile-pdf-product-catalog'); ?></a>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:inline;" onsubmit="return confirm(<?php echo esc_attr(wp_json_encode(__('Delete this catalog?', 'hdwebmobile-pdf-product-catalog'))); ?>);">
                            <input type="hidden" name="action" value="hdcat_delete_catalog" />
                            <input type="hidden" name="catalog_id" value="<?php echo esc_attr($id); ?>" />
                            <?php wp_nonce_field(self::NONCE_DELETE, 'hdcat_nonce', false); ?>
                            <button type="submit" class="button button-small"><?php esc_html_e('Delete', 'hdwebmobile-pdf-product-catalog'); ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    private function render_form($c)
    {
        wp_enqueue_script('wc-enhanced-select');
        wp_enqueue_style('woocommerce_admin_styles');
        $is_new = null === $c;
        $c      = $is_new ? HDCAT_Catalogs::defaults() : $c;
        $field_labels = array(
            'image'   => __('Image', 'hdwebmobile-pdf-product-catalog'),
            'sku'     => __('SKU', 'hdwebmobile-pdf-product-catalog'),
            'excerpt' => __('Short description', 'hdwebmobile-pdf-product-catalog'),
            'price'   => __('Price', 'hdwebmobile-pdf-product-catalog'),
            'stock'   => __('Stock status', 'hdwebmobile-pdf-product-catalog'),
        );
        ?>
        <h2><?php echo $is_new ? esc_html__('Add catalog', 'hdwebmobile-pdf-product-catalog') : esc_html__('Edit catalog', 'hdwebmobile-pdf-product-catalog'); ?></h2>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="hdcat_save_catalog" />
            <input type="hidden" name="catalog_id" value="<?php echo esc_attr($c['id']); ?>" />
            <?php wp_nonce_field(self::NONCE_SAVE, 'hdcat_nonce'); ?>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><label for="hdcat-title"><?php esc_html_e('Title', 'hdwebmobile-pdf-product-catalog'); ?></label></th>
                    <td><input type="text" id="hdcat-title" name="title" class="regular-text" maxlength="100" required value="<?php echo esc_attr($c['title']); ?>" placeholder="<?php esc_attr_e('e.g. Spring 2027 Price List', 'hdwebmobile-pdf-product-catalog'); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><label for="hdcat-subtitle"><?php esc_html_e('Subtitle', 'hdwebmobile-pdf-product-catalog'); ?></label></th>
                    <td><input type="text" id="hdcat-subtitle" name="subtitle" class="large-text" maxlength="200" value="<?php echo esc_attr($c['subtitle']); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Products', 'hdwebmobile-pdf-product-catalog'); ?></th>
                    <td>
                        <select name="categories[]" multiple="multiple" class="wc-enhanced-select" style="width:100%;max-width:520px;" data-placeholder="<?php esc_attr_e('All categories', 'hdwebmobile-pdf-product-catalog'); ?>">
                            <?php foreach (HDCAT_Catalogs::category_choices() as $tid => $name) : ?>
                                <option value="<?php echo esc_attr($tid); ?>" <?php selected(in_array((int) $tid, $c['categories'], true)); ?>><?php echo esc_html($name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p><label><input type="checkbox" name="out_of_stock" value="1" <?php checked($c['out_of_stock']); ?> /> <?php esc_html_e('Include out-of-stock products', 'hdwebmobile-pdf-product-catalog'); ?></label></p>
                        <p class="description"><?php
                            /* translators: %d: maximum number of products */
                            echo esc_html(sprintf(__('Only published products that are visible in your shop are included, up to %d per catalog.', 'hdwebmobile-pdf-product-catalog'), HDCAT_Catalogs::MAX_PRODUCTS));
                        ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Show', 'hdwebmobile-pdf-product-catalog'); ?></th>
                    <td>
                        <?php foreach ($field_labels as $key => $label) : ?>
                            <label style="margin-right:14px;"><input type="checkbox" name="fields[]" value="<?php echo esc_attr($key); ?>" <?php checked(in_array($key, $c['fields'], true)); ?> /> <?php echo esc_html($label); ?></label>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Layout', 'hdwebmobile-pdf-product-catalog'); ?></th>
                    <td>
                        <select name="layout">
                            <option value="grid3" <?php selected($c['layout'], 'grid3'); ?>><?php esc_html_e('Grid, 3 per row', 'hdwebmobile-pdf-product-catalog'); ?></option>
                            <option value="grid2" <?php selected($c['layout'], 'grid2'); ?>><?php esc_html_e('Grid, 2 per row', 'hdwebmobile-pdf-product-catalog'); ?></option>
                            <option value="list" <?php selected($c['layout'], 'list'); ?>><?php esc_html_e('Compact price list', 'hdwebmobile-pdf-product-catalog'); ?></option>
                        </select>
                        <label style="margin-left:12px;"><?php esc_html_e('Order by', 'hdwebmobile-pdf-product-catalog'); ?>
                            <select name="orderby">
                                <option value="category" <?php selected($c['orderby'], 'category'); ?>><?php esc_html_e('Category, then name', 'hdwebmobile-pdf-product-catalog'); ?></option>
                                <option value="name" <?php selected($c['orderby'], 'name'); ?>><?php esc_html_e('Name', 'hdwebmobile-pdf-product-catalog'); ?></option>
                                <option value="sku" <?php selected($c['orderby'], 'sku'); ?>><?php esc_html_e('SKU', 'hdwebmobile-pdf-product-catalog'); ?></option>
                                <option value="price" <?php selected($c['orderby'], 'price'); ?>><?php esc_html_e('Price', 'hdwebmobile-pdf-product-catalog'); ?></option>
                            </select>
                        </label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Pages', 'hdwebmobile-pdf-product-catalog'); ?></th>
                    <td>
                        <label><input type="checkbox" name="cover" value="1" <?php checked($c['cover']); ?> /> <?php esc_html_e('Cover page (uses your site logo)', 'hdwebmobile-pdf-product-catalog'); ?></label>
                        <label style="margin-left:14px;"><input type="checkbox" name="toc" value="1" <?php checked($c['toc']); ?> /> <?php esc_html_e('Contents page (when ordered by category)', 'hdwebmobile-pdf-product-catalog'); ?></label>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Branding', 'hdwebmobile-pdf-product-catalog'); ?></th>
                    <td>
                        <label><?php esc_html_e('Accent colour', 'hdwebmobile-pdf-product-catalog'); ?> <input type="color" name="accent" value="<?php echo esc_attr($c['accent']); ?>" /></label>
                        <p><label><?php esc_html_e('Footer text (optional)', 'hdwebmobile-pdf-product-catalog'); ?><br /><input type="text" name="footer" class="large-text" maxlength="200" value="<?php echo esc_attr($c['footer']); ?>" placeholder="<?php esc_attr_e('e.g. Prices excl. VAT · sales@example.com', 'hdwebmobile-pdf-product-catalog'); ?>" /></label></p>
                        <p class="description"><?php esc_html_e('Printed at the bottom of every page. Leave empty for no footer; page numbers are always shown.', 'hdwebmobile-pdf-product-catalog'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Share with customers', 'hdwebmobile-pdf-product-catalog'); ?></th>
                    <td>
                        <label><input type="checkbox" name="public" value="1" <?php checked($c['public']); ?> /> <?php esc_html_e('Create a private link anyone with the link can open (not listed in search engines)', 'hdwebmobile-pdf-product-catalog'); ?></label>
                        <?php if ($c['public']) : ?>
                            <p><label><input type="checkbox" name="new_key" value="1" /> <?php esc_html_e('Make a new link (the old link stops working)', 'hdwebmobile-pdf-product-catalog'); ?></label></p>
                        <?php endif; ?>
                        <p class="description"><?php esc_html_e('Prices on the shared link are the prices that visitor would see in your shop.', 'hdwebmobile-pdf-product-catalog'); ?></p>
                    </td>
                </tr>
            </table>
            <p>
                <?php submit_button($is_new ? __('Add catalog', 'hdwebmobile-pdf-product-catalog') : __('Save catalog', 'hdwebmobile-pdf-product-catalog'), 'primary', 'submit', false); ?>
                <a class="button" href="<?php echo esc_url(self::page_url()); ?>"><?php esc_html_e('Cancel', 'hdwebmobile-pdf-product-catalog'); ?></a>
            </p>
        </form>
        <?php
    }
}
