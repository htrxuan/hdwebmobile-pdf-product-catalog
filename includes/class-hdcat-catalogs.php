<?php

namespace htrxuan\hdcat;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Catalog definitions (storage + validation) and the product query behind each catalog.
 *
 * Catalogs live in one option. Every field is validated on save. The product query only
 * ever returns published products that are visible in the shop catalog -- drafts, private
 * products and products hidden from the catalog never appear, even through a shared link.
 */
class HDCAT_Catalogs
{

    const OPTION       = 'hdcat_catalogs';
    const MAX_CATALOGS = 20;
    const MAX_PRODUCTS = 500;

    const LAYOUTS = array('grid3', 'grid2', 'list');
    const ORDERS  = array('category', 'name', 'sku', 'price');
    const FIELDS  = array('image', 'sku', 'excerpt', 'price', 'stock');

    public static function defaults()
    {
        return array(
            'id'          => '',
            'title'       => '',
            'subtitle'    => '',
            'categories'  => array(),
            'out_of_stock' => false,
            'layout'      => 'grid3',
            'orderby'     => 'category',
            'fields'      => array('image', 'sku', 'price'),
            'cover'       => true,
            'toc'         => true,
            'accent'      => '#1d2327',
            'footer'      => '',
            'public'      => false,
            'key'         => '',
        );
    }

    /** @return array<string, array> id => catalog */
    public static function all()
    {
        $stored = get_option(self::OPTION, array());
        $out    = array();
        foreach (is_array($stored) ? $stored : array() as $id => $c) {
            if (is_array($c) && is_string($id) && '' !== $id) {
                $out[$id] = array_merge(self::defaults(), array_intersect_key($c, self::defaults()), array('id' => $id));
            }
        }
        return $out;
    }

    public static function get($id)
    {
        $all = self::all();
        return isset($all[$id]) ? $all[$id] : null;
    }

    public static function category_choices()
    {
        $terms = get_terms(array('taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name'));
        $out   = array();
        if (!is_wp_error($terms)) {
            foreach ($terms as $t) {
                $out[(int) $t->term_id] = $t->name;
            }
        }
        return $out;
    }

    /**
     * Validates and stores one catalog. $input must already be unslashed.
     *
     * @return string|\WP_Error Catalog id.
     */
    public static function save($input, $id = '')
    {
        $all = self::all();
        if ('' !== $id && !isset($all[$id])) {
            return new \WP_Error('hdcat_missing', __('That catalog no longer exists.', 'hdwebmobile-pdf-product-catalog'));
        }
        if ('' === $id && count($all) >= self::MAX_CATALOGS) {
            return new \WP_Error('hdcat_limit', __('You have reached the maximum number of catalogs.', 'hdwebmobile-pdf-product-catalog'));
        }
        $title = mb_substr(sanitize_text_field($input['title'] ?? ''), 0, 100);
        if ('' === $title) {
            return new \WP_Error('hdcat_title', __('Enter a catalog title.', 'hdwebmobile-pdf-product-catalog'));
        }
        $cats    = array();
        $allowed = self::category_choices();
        foreach ((array) ($input['categories'] ?? array()) as $c) {
            if (isset($allowed[(int) $c])) {
                $cats[] = (int) $c;
            }
        }
        $fields = array_values(array_intersect(self::FIELDS, (array) ($input['fields'] ?? array())));
        $public = !empty($input['public']);
        $old    = '' !== $id ? $all[$id] : self::defaults();

        $catalog = array(
            'title'        => $title,
            'subtitle'     => mb_substr(sanitize_text_field($input['subtitle'] ?? ''), 0, 200),
            'categories'   => array_values(array_unique($cats)),
            'out_of_stock' => !empty($input['out_of_stock']),
            'layout'       => in_array($input['layout'] ?? '', self::LAYOUTS, true) ? $input['layout'] : 'grid3',
            'orderby'      => in_array($input['orderby'] ?? '', self::ORDERS, true) ? $input['orderby'] : 'category',
            'fields'       => $fields,
            'cover'        => !empty($input['cover']),
            'toc'          => !empty($input['toc']),
            'accent'       => sanitize_hex_color($input['accent'] ?? '') ? sanitize_hex_color($input['accent']) : '#1d2327',
            'footer'       => mb_substr(sanitize_text_field($input['footer'] ?? ''), 0, 200),
            'public'       => $public,
            // Keep the link stable while sharing stays on; a new key each time it is switched on.
            'key'          => $public ? ('' !== $old['key'] && $old['public'] ? $old['key'] : wp_generate_password(24, false, false)) : '',
        );
        if (!empty($input['new_key']) && $public) {
            $catalog['key'] = wp_generate_password(24, false, false);
        }
        $new_id       = '' !== $id ? $id : 'c' . strtolower(wp_generate_password(8, false, false));
        $all[$new_id] = $catalog;
        foreach ($all as $k => $c) {
            unset($all[$k]['id']);
        }
        update_option(self::OPTION, $all, false);
        return $new_id;
    }

    public static function delete($id)
    {
        $all = self::all();
        unset($all[$id]);
        foreach ($all as $k => $c) {
            unset($all[$k]['id']);
        }
        update_option(self::OPTION, $all, false);
    }

    /**
     * Products for a catalog, grouped by category name (one group when not sorted by category).
     *
     * @return array<string, \WC_Product[]>
     */
    public static function products($catalog)
    {
        $args = array(
            'status'     => 'publish',
            'visibility' => 'catalog',
            'limit'      => self::MAX_PRODUCTS,
            'orderby'    => 'title',
            'order'      => 'ASC',
            'type'       => array('simple', 'variable', 'grouped', 'external'),
        );
        if ($catalog['categories']) {
            $slugs = array();
            foreach ($catalog['categories'] as $tid) {
                $t = get_term($tid, 'product_cat');
                if ($t && !is_wp_error($t)) {
                    $slugs[] = $t->slug;
                }
            }
            $args['category'] = $slugs;
        }
        if (!$catalog['out_of_stock']) {
            $args['stock_status'] = array('instock', 'onbackorder');
        }
        if ('sku' === $catalog['orderby']) {
            $args['orderby']  = 'meta_value';
            $args['meta_key'] = '_sku'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin-triggered catalog build, capped at MAX_PRODUCTS.
        } elseif ('price' === $catalog['orderby']) {
            $args['orderby']  = 'meta_value_num';
            $args['meta_key'] = '_price'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin-triggered catalog build, capped at MAX_PRODUCTS.
        }
        $products = wc_get_products($args);
        $products = array_values(array_filter($products, function ($p) {
            return $p instanceof \WC_Product && $p->is_visible() && '' === $p->get_post_password();
        }));

        if ('category' !== $catalog['orderby']) {
            return array('' => $products);
        }
        $groups = array();
        foreach ($products as $p) {
            $name = __('Other products', 'hdwebmobile-pdf-product-catalog');
            foreach ($p->get_category_ids() as $cid) {
                if (!$catalog['categories'] || in_array((int) $cid, $catalog['categories'], true)) {
                    $term = get_term($cid, 'product_cat');
                    if ($term && !is_wp_error($term)) {
                        $name = $term->name;
                        break;
                    }
                }
            }
            $groups[$name][] = $p;
        }
        ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
        return $groups;
    }
}
