<?php
/**
 * Frontend shortcode rendering.
 *
 * @package Resort360View
 */

if (!defined('ABSPATH')) {
    exit;
}

class R360_Frontend
{
    /**
     * Track rendered shortcodes for unique IDs.
     *
     * @var int
     */
    private static $instance = 0;

    /**
     * Register frontend hooks.
     */
    public static function init(): void
    {
        add_shortcode('resort_360', array(__CLASS__, 'render_shortcode'));
    }

    /**
     * Render the resort 360 shortcode.
     *
     * @param array|string $atts Shortcode attributes.
     * @return string
     */
    public static function render_shortcode($atts): string
    {
        $atts = shortcode_atts(
            array(
                'area' => '',
                'scene' => '',
                'height' => 520,
            ),
            (array) $atts,
            'resort_360'
        );

        $height = max(280, min(900, absint($atts['height'])));
        $area = sanitize_title((string) $atts['area']);
        $scene = sanitize_title((string) $atts['scene']);
        $scenes = self::get_scenes($area, $scene);

        if (!$scenes) {
            return '<div class="r360-empty">' . esc_html__('No active 360 views are available yet.', 'resort-360-view') . '</div>';
        }

        self::enqueue_assets();

        self::$instance++;
        $instance_id = 'r360-viewer-' . self::$instance;
        $json = wp_json_encode($scenes);

        ob_start();
        ?>
        <div class="r360-viewer" id="<?php echo esc_attr($instance_id); ?>" data-scenes="<?php echo esc_attr($json); ?>" style="<?php echo esc_attr('--r360-height:' . $height . 'px;'); ?>">
            <div class="r360-toolbar" role="tablist" aria-label="<?php esc_attr_e('360 view areas', 'resort-360-view'); ?>">
                <?php foreach (self::get_area_buttons($scenes) as $button_index => $button) : ?>
                    <button
                        type="button"
                        class="r360-area-button <?php echo 0 === $button_index ? 'is-active' : ''; ?>"
                        data-r360-area="<?php echo esc_attr($button['slug']); ?>"
                        role="tab"
                        aria-selected="<?php echo 0 === $button_index ? 'true' : 'false'; ?>">
                        <?php echo esc_html($button['name']); ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="r360-stage">
                <div class="r360-panorama" data-r360-panorama></div>
                <div class="r360-loading"><?php esc_html_e('Loading 360 view...', 'resort-360-view'); ?></div>
            </div>

            <div class="r360-meta">
                <div>
                    <h3 data-r360-title></h3>
                    <p data-r360-caption></p>
                </div>
                <div class="r360-hint"><?php esc_html_e('Drag to explore', 'resort-360-view'); ?></div>
            </div>

            <div class="r360-thumbnails" aria-label="<?php esc_attr_e('360 scenes', 'resort-360-view'); ?>">
                <?php foreach ($scenes as $index => $scene_data) : ?>
                    <button
                        type="button"
                        class="r360-thumbnail <?php echo 0 === $index ? 'is-active' : ''; ?>"
                        data-r360-scene="<?php echo esc_attr($scene_data['slug']); ?>"
                        data-r360-area="<?php echo esc_attr($scene_data['areaSlug']); ?>">
                        <span class="r360-thumb-image" style="<?php echo esc_attr('background-image:url(' . esc_url_raw($scene_data['image']) . ');'); ?>"></span>
                        <span class="r360-thumb-title"><?php echo esc_html($scene_data['title']); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Load viewer assets.
     */
    private static function enqueue_assets(): void
    {
        wp_enqueue_style(
            'r360-pannellum',
            R360_PLUGIN_URL . 'assets/vendor/pannellum/pannellum.css',
            array(),
            R360_VERSION
        );

        wp_enqueue_style(
            'r360-frontend',
            R360_PLUGIN_URL . 'assets/css/frontend.css',
            array('r360-pannellum'),
            R360_VERSION
        );

        wp_enqueue_script(
            'r360-pannellum',
            R360_PLUGIN_URL . 'assets/vendor/pannellum/pannellum.js',
            array(),
            R360_VERSION,
            true
        );

        wp_enqueue_script(
            'r360-frontend',
            R360_PLUGIN_URL . 'assets/js/frontend.js',
            array('r360-pannellum'),
            R360_VERSION,
            true
        );
    }

    /**
     * Query active scenes.
     *
     * @param string $area_filter  Optional area slug.
     * @param string $scene_filter Optional scene slug.
     * @return array
     */
    private static function get_scenes(string $area_filter, string $scene_filter): array
    {
        $query_args = array(
            'post_type' => R360_Plugin::POST_TYPE,
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => array(
                'menu_order' => 'ASC',
                'title' => 'ASC',
            ),
            'meta_query' => array(
                array(
                    'key' => R360_Plugin::META_ACTIVE,
                    'value' => '1',
                    'compare' => '=',
                ),
            ),
        );

        if ($scene_filter) {
            $query_args['name'] = $scene_filter;
        }

        if ($area_filter) {
            $query_args['tax_query'] = array(
                array(
                    'taxonomy' => R360_Plugin::TAXONOMY,
                    'field' => 'slug',
                    'terms' => $area_filter,
                ),
            );
        }

        $query = new WP_Query($query_args);
        $scenes = array();

        foreach ($query->posts as $post) {
            $attachment_id = (int) get_post_meta($post->ID, R360_Plugin::META_ATTACHMENT_ID, true);
            $image_url = $attachment_id ? wp_get_attachment_url($attachment_id) : '';

            if (!$image_url) {
                continue;
            }

            $terms = wp_get_object_terms($post->ID, R360_Plugin::TAXONOMY);
            $area_term = (!is_wp_error($terms) && $terms) ? $terms[0] : null;

            $scenes[] = array(
                'id' => (int) $post->ID,
                'title' => get_the_title($post->ID),
                'slug' => $post->post_name,
                'caption' => (string) get_post_meta($post->ID, R360_Plugin::META_CAPTION, true),
                'areaSlug' => $area_term ? $area_term->slug : 'resort',
                'areaName' => $area_term ? $area_term->name : __('Resort', 'resort-360-view'),
                'image' => esc_url_raw($image_url),
            );
        }

        wp_reset_postdata();

        return $scenes;
    }

    /**
     * Return unique area buttons in scene order.
     *
     * @param array $scenes Scene data.
     * @return array
     */
    private static function get_area_buttons(array $scenes): array
    {
        $buttons = array();

        foreach ($scenes as $scene) {
            if (!isset($buttons[$scene['areaSlug']])) {
                $buttons[$scene['areaSlug']] = array(
                    'slug' => $scene['areaSlug'],
                    'name' => $scene['areaName'],
                );
            }
        }

        return array_values($buttons);
    }
}
