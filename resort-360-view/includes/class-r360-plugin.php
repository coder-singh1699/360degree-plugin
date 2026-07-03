<?php
/**
 * Core plugin registration.
 *
 * @package Resort360View
 */

if (!defined('ABSPATH')) {
    exit;
}

class R360_Plugin
{
    public const POST_TYPE = 'r360_scene';
    public const TAXONOMY = 'r360_area';
    public const META_ATTACHMENT_ID = '_r360_panorama_attachment_id';
    public const META_ACTIVE = '_r360_active';
    public const META_SORT_ORDER = '_r360_sort_order';
    public const META_CAPTION = '_r360_caption';

    /**
     * Start the plugin.
     */
    public static function init(): void
    {
        add_action('init', array(__CLASS__, 'register_content_types'));

        if (is_admin()) {
            R360_Admin::init();
        }

        R360_Frontend::init();
    }

    /**
     * Register the custom post type and area taxonomy.
     */
    public static function register_content_types(): void
    {
        register_post_type(
            self::POST_TYPE,
            array(
                'labels' => array(
                    'name' => __('360 Scenes', 'resort-360-view'),
                    'singular_name' => __('360 Scene', 'resort-360-view'),
                ),
                'public' => false,
                'show_ui' => false,
                'show_in_menu' => false,
                'supports' => array('title'),
                'capability_type' => 'post',
                'map_meta_cap' => true,
                'rewrite' => false,
                'query_var' => false,
            )
        );

        register_taxonomy(
            self::TAXONOMY,
            self::POST_TYPE,
            array(
                'labels' => array(
                    'name' => __('360 Areas', 'resort-360-view'),
                    'singular_name' => __('360 Area', 'resort-360-view'),
                ),
                'public' => false,
                'show_ui' => false,
                'show_admin_column' => false,
                'hierarchical' => false,
                'rewrite' => false,
                'query_var' => false,
            )
        );
    }

    /**
     * Activation tasks.
     */
    public static function activate(): void
    {
        self::register_content_types();
        self::ensure_default_terms();
        flush_rewrite_rules();
    }

    /**
     * Deactivation tasks.
     */
    public static function deactivate(): void
    {
        flush_rewrite_rules();
    }

    /**
     * Create the default resort area taxonomy terms.
     */
    public static function ensure_default_terms(): void
    {
        $terms = array(
            'resort' => __('Resort', 'resort-360-view'),
            'restaurant' => __('Restaurant', 'resort-360-view'),
            'cottages' => __('Cottages', 'resort-360-view'),
            'amenities' => __('Amenities', 'resort-360-view'),
        );

        foreach ($terms as $slug => $name) {
            if (!term_exists($slug, self::TAXONOMY)) {
                wp_insert_term($name, self::TAXONOMY, array('slug' => $slug));
            }
        }
    }

    /**
     * Return available area terms.
     *
     * @return WP_Term[]
     */
    public static function get_area_terms(): array
    {
        self::ensure_default_terms();

        $terms = get_terms(
            array(
                'taxonomy' => self::TAXONOMY,
                'hide_empty' => false,
                'orderby' => 'name',
                'order' => 'ASC',
            )
        );

        if (is_wp_error($terms)) {
            return array();
        }

        return $terms;
    }
}
