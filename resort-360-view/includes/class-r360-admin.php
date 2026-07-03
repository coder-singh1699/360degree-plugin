<?php
/**
 * Admin management screen.
 *
 * @package Resort360View
 */

if (!defined('ABSPATH')) {
    exit;
}

class R360_Admin
{
    private const PAGE_SLUG = 'resort-360-view';

    /**
     * Register admin hooks.
     */
    public static function init(): void
    {
        add_action('admin_menu', array(__CLASS__, 'add_menu_page'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_assets'));
        add_action('admin_post_r360_save_scene', array(__CLASS__, 'handle_save_scene'));
        add_action('admin_post_r360_delete_scene', array(__CLASS__, 'handle_delete_scene'));
        add_action('admin_post_r360_toggle_scene', array(__CLASS__, 'handle_toggle_scene'));
    }

    /**
     * Add the plugin admin page.
     */
    public static function add_menu_page(): void
    {
        add_menu_page(
            __('360 Resort Views', 'resort-360-view'),
            __('360 Resort Views', 'resort-360-view'),
            'manage_options',
            self::PAGE_SLUG,
            array(__CLASS__, 'render_page'),
            'dashicons-format-gallery',
            26
        );
    }

    /**
     * Load admin styles only for this plugin page.
     *
     * @param string $hook Current admin page hook.
     */
    public static function enqueue_assets(string $hook): void
    {
        if ('toplevel_page_' . self::PAGE_SLUG !== $hook) {
            return;
        }

        wp_enqueue_style(
            'r360-admin',
            R360_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            R360_VERSION
        );
    }

    /**
     * Render the admin page.
     */
    public static function render_page(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to manage 360 scenes.', 'resort-360-view'));
        }

        R360_Plugin::ensure_default_terms();

        $editing_scene = self::get_editing_scene();
        $notice = isset($_GET['r360_notice']) ? sanitize_key(wp_unslash($_GET['r360_notice'])) : '';
        $error = isset($_GET['r360_error']) ? sanitize_text_field(wp_unslash($_GET['r360_error'])) : '';
        ?>
        <div class="wrap r360-admin">
            <h1><?php esc_html_e('360 Resort Views', 'resort-360-view'); ?></h1>

            <?php self::render_notice($notice, $error); ?>

            <div class="r360-admin-layout">
                <section class="r360-admin-panel">
                    <h2>
                        <?php
                        echo $editing_scene
                            ? esc_html__('Edit 360 Scene', 'resort-360-view')
                            : esc_html__('Add 360 Scene', 'resort-360-view');
                        ?>
                    </h2>
                    <?php self::render_form($editing_scene); ?>
                </section>

                <section class="r360-admin-panel">
                    <h2><?php esc_html_e('Uploaded Scenes', 'resort-360-view'); ?></h2>
                    <?php self::render_scene_table(); ?>
                </section>
            </div>
        </div>
        <?php
    }

    /**
     * Show operation notices.
     *
     * @param string $notice Notice key.
     * @param string $error  Error message.
     */
    private static function render_notice(string $notice, string $error): void
    {
        if (!empty($error)) {
            printf(
                '<div class="notice notice-error"><p>%s</p></div>',
                esc_html($error)
            );
            return;
        }

        $messages = array(
            'saved' => __('Scene saved.', 'resort-360-view'),
            'deleted' => __('Scene deleted.', 'resort-360-view'),
            'updated' => __('Scene updated.', 'resort-360-view'),
        );

        if (isset($messages[$notice])) {
            printf(
                '<div class="notice notice-success is-dismissible"><p>%s</p></div>',
                esc_html($messages[$notice])
            );
        }
    }

    /**
     * Return the scene being edited, if requested.
     *
     * @return WP_Post|null
     */
    private static function get_editing_scene(): ?WP_Post
    {
        $scene_id = isset($_GET['scene_id']) ? absint($_GET['scene_id']) : 0;

        if (!$scene_id) {
            return null;
        }

        $scene = get_post($scene_id);

        if (!$scene || R360_Plugin::POST_TYPE !== $scene->post_type) {
            return null;
        }

        return $scene;
    }

    /**
     * Render the add/edit form.
     *
     * @param WP_Post|null $scene Scene being edited.
     */
    private static function render_form(?WP_Post $scene): void
    {
        $scene_id = $scene ? (int) $scene->ID : 0;
        $title = $scene ? $scene->post_title : '';
        $slug = $scene ? $scene->post_name : '';
        $sort_order = $scene ? (int) get_post_meta($scene_id, R360_Plugin::META_SORT_ORDER, true) : 0;
        $caption = $scene ? (string) get_post_meta($scene_id, R360_Plugin::META_CAPTION, true) : '';
        $is_active = $scene ? '1' === (string) get_post_meta($scene_id, R360_Plugin::META_ACTIVE, true) : true;
        $attachment_id = $scene ? (int) get_post_meta($scene_id, R360_Plugin::META_ATTACHMENT_ID, true) : 0;
        $current_area = self::get_scene_area_slug($scene_id);
        $attachment_url = $attachment_id ? wp_get_attachment_url($attachment_id) : '';
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data" class="r360-scene-form">
            <?php wp_nonce_field('r360_save_scene', 'r360_nonce'); ?>
            <input type="hidden" name="action" value="r360_save_scene">
            <input type="hidden" name="scene_id" value="<?php echo esc_attr((string) $scene_id); ?>">

            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th scope="row"><label for="r360_title"><?php esc_html_e('Display Title', 'resort-360-view'); ?></label></th>
                        <td><input type="text" id="r360_title" name="r360_title" class="regular-text" required value="<?php echo esc_attr($title); ?>"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="r360_slug"><?php esc_html_e('Scene Slug', 'resort-360-view'); ?></label></th>
                        <td>
                            <input type="text" id="r360_slug" name="r360_slug" class="regular-text" value="<?php echo esc_attr($slug); ?>">
                            <p class="description"><?php esc_html_e('Optional. Used by the scene shortcode filter, for example scene="beach-cottage".', 'resort-360-view'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="r360_area"><?php esc_html_e('Area', 'resort-360-view'); ?></label></th>
                        <td>
                            <select id="r360_area" name="r360_area" required>
                                <?php foreach (R360_Plugin::get_area_terms() as $term) : ?>
                                    <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($current_area, $term->slug); ?>>
                                        <?php echo esc_html($term->name); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="r360_panorama"><?php esc_html_e('360 Panorama Image', 'resort-360-view'); ?></label></th>
                        <td>
                            <input type="file" id="r360_panorama" name="r360_panorama" accept="image/jpeg,image/png,image/webp" <?php echo $scene ? '' : 'required'; ?>>
                            <p class="description"><?php esc_html_e('Upload an equirectangular JPG, PNG, or WebP panorama.', 'resort-360-view'); ?></p>
                            <?php if ($attachment_url) : ?>
                                <p class="r360-current-file">
                                    <?php esc_html_e('Current file:', 'resort-360-view'); ?>
                                    <a href="<?php echo esc_url($attachment_url); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(basename((string) wp_parse_url($attachment_url, PHP_URL_PATH))); ?></a>
                                </p>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="r360_sort_order"><?php esc_html_e('Sort Order', 'resort-360-view'); ?></label></th>
                        <td><input type="number" id="r360_sort_order" name="r360_sort_order" value="<?php echo esc_attr((string) $sort_order); ?>" step="1"></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="r360_caption"><?php esc_html_e('Caption', 'resort-360-view'); ?></label></th>
                        <td><textarea id="r360_caption" name="r360_caption" rows="3" class="large-text"><?php echo esc_textarea($caption); ?></textarea></td>
                    </tr>
                    <tr>
                        <th scope="row"><?php esc_html_e('Status', 'resort-360-view'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="r360_active" value="1" <?php checked($is_active); ?>>
                                <?php esc_html_e('Active on frontend', 'resort-360-view'); ?>
                            </label>
                        </td>
                    </tr>
                </tbody>
            </table>

            <?php submit_button($scene ? __('Update Scene', 'resort-360-view') : __('Add Scene', 'resort-360-view')); ?>

            <?php if ($scene) : ?>
                <p><a href="<?php echo esc_url(admin_url('admin.php?page=' . self::PAGE_SLUG)); ?>"><?php esc_html_e('Cancel editing', 'resort-360-view'); ?></a></p>
            <?php endif; ?>
        </form>
        <?php
    }

    /**
     * Render all scenes in a table.
     */
    private static function render_scene_table(): void
    {
        $scenes = get_posts(
            array(
                'post_type' => R360_Plugin::POST_TYPE,
                'post_status' => 'any',
                'numberposts' => -1,
                'orderby' => array(
                    'menu_order' => 'ASC',
                    'title' => 'ASC',
                ),
            )
        );

        if (!$scenes) {
            echo '<p>' . esc_html__('No 360 scenes have been added yet.', 'resort-360-view') . '</p>';
            return;
        }
        ?>
        <table class="widefat striped r360-scene-table">
            <thead>
                <tr>
                    <th><?php esc_html_e('Scene', 'resort-360-view'); ?></th>
                    <th><?php esc_html_e('Area', 'resort-360-view'); ?></th>
                    <th><?php esc_html_e('Status', 'resort-360-view'); ?></th>
                    <th><?php esc_html_e('Shortcode', 'resort-360-view'); ?></th>
                    <th><?php esc_html_e('Actions', 'resort-360-view'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($scenes as $scene) : ?>
                    <?php
                    $scene_id = (int) $scene->ID;
                    $area_slug = self::get_scene_area_slug($scene_id);
                    $area = $area_slug ? get_term_by('slug', $area_slug, R360_Plugin::TAXONOMY) : null;
                    $is_active = '1' === (string) get_post_meta($scene_id, R360_Plugin::META_ACTIVE, true);
                    $edit_url = add_query_arg(
                        array(
                            'page' => self::PAGE_SLUG,
                            'scene_id' => $scene_id,
                        ),
                        admin_url('admin.php')
                    );
                    $toggle_url = wp_nonce_url(
                        add_query_arg(
                            array(
                                'action' => 'r360_toggle_scene',
                                'scene_id' => $scene_id,
                            ),
                            admin_url('admin-post.php')
                        ),
                        'r360_toggle_scene_' . $scene_id
                    );
                    $delete_url = wp_nonce_url(
                        add_query_arg(
                            array(
                                'action' => 'r360_delete_scene',
                                'scene_id' => $scene_id,
                            ),
                            admin_url('admin-post.php')
                        ),
                        'r360_delete_scene_' . $scene_id
                    );
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo esc_html(get_the_title($scene_id)); ?></strong>
                            <div class="row-actions"><?php echo esc_html($scene->post_name); ?></div>
                        </td>
                        <td><?php echo $area ? esc_html($area->name) : esc_html__('Not assigned', 'resort-360-view'); ?></td>
                        <td>
                            <span class="r360-status <?php echo $is_active ? 'is-active' : 'is-inactive'; ?>">
                                <?php echo $is_active ? esc_html__('Active', 'resort-360-view') : esc_html__('Inactive', 'resort-360-view'); ?>
                            </span>
                        </td>
                        <td><code>[resort_360 scene="<?php echo esc_attr($scene->post_name); ?>"]</code></td>
                        <td class="r360-actions">
                            <a class="button button-small" href="<?php echo esc_url($edit_url); ?>"><?php esc_html_e('Edit', 'resort-360-view'); ?></a>
                            <a class="button button-small" href="<?php echo esc_url($toggle_url); ?>">
                                <?php echo $is_active ? esc_html__('Deactivate', 'resort-360-view') : esc_html__('Activate', 'resort-360-view'); ?>
                            </a>
                            <a class="button button-small button-link-delete" href="<?php echo esc_url($delete_url); ?>" onclick="return confirm('<?php echo esc_js(__('Delete this 360 scene?', 'resort-360-view')); ?>');">
                                <?php esc_html_e('Delete', 'resort-360-view'); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    /**
     * Save a scene.
     */
    public static function handle_save_scene(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to save 360 scenes.', 'resort-360-view'));
        }

        check_admin_referer('r360_save_scene', 'r360_nonce');
        R360_Plugin::ensure_default_terms();

        $scene_id = isset($_POST['scene_id']) ? absint($_POST['scene_id']) : 0;
        $title = isset($_POST['r360_title']) ? sanitize_text_field(wp_unslash($_POST['r360_title'])) : '';
        $slug = isset($_POST['r360_slug']) ? sanitize_title(wp_unslash($_POST['r360_slug'])) : '';
        $area_slug = isset($_POST['r360_area']) ? sanitize_title(wp_unslash($_POST['r360_area'])) : '';
        $sort_order = isset($_POST['r360_sort_order']) ? (int) $_POST['r360_sort_order'] : 0;
        $caption = isset($_POST['r360_caption']) ? sanitize_textarea_field(wp_unslash($_POST['r360_caption'])) : '';
        $is_active = isset($_POST['r360_active']) ? '1' : '0';

        if ('' === $title) {
            self::redirect_with_error(__('Display title is required.', 'resort-360-view'));
        }

        if (!$scene_id && empty($_FILES['r360_panorama']['name'])) {
            self::redirect_with_error(__('A panorama image is required for new scenes.', 'resort-360-view'));
        }

        $term = get_term_by('slug', $area_slug, R360_Plugin::TAXONOMY);

        if (!$term) {
            self::redirect_with_error(__('Please choose a valid area.', 'resort-360-view'));
        }

        $post_data = array(
            'post_type' => R360_Plugin::POST_TYPE,
            'post_title' => $title,
            'post_status' => 'publish',
            'menu_order' => $sort_order,
        );

        if ($slug) {
            $post_data['post_name'] = $slug;
        }

        $is_new_scene = !$scene_id;

        if ($scene_id) {
            $existing = get_post($scene_id);

            if (!$existing || R360_Plugin::POST_TYPE !== $existing->post_type) {
                self::redirect_with_error(__('Scene was not found.', 'resort-360-view'));
            }

            $post_data['ID'] = $scene_id;
            $saved_id = wp_update_post($post_data, true);
        } else {
            $saved_id = wp_insert_post($post_data, true);
        }

        if (is_wp_error($saved_id)) {
            self::redirect_with_error($saved_id->get_error_message());
        }

        $scene_id = (int) $saved_id;
        wp_set_object_terms($scene_id, $area_slug, R360_Plugin::TAXONOMY, false);
        update_post_meta($scene_id, R360_Plugin::META_ACTIVE, $is_active);
        update_post_meta($scene_id, R360_Plugin::META_SORT_ORDER, $sort_order);
        update_post_meta($scene_id, R360_Plugin::META_CAPTION, $caption);

        if (!empty($_FILES['r360_panorama']['name'])) {
            $attachment_id = R360_Storage::upload_panorama('r360_panorama', $area_slug, $scene_id);

            if (is_wp_error($attachment_id)) {
                if ($is_new_scene) {
                    wp_delete_post($scene_id, true);
                }

                self::redirect_with_error($attachment_id->get_error_message(), $is_new_scene ? 0 : $scene_id);
            }

            update_post_meta($scene_id, R360_Plugin::META_ATTACHMENT_ID, (int) $attachment_id);
        }

        $attachment_id = (int) get_post_meta($scene_id, R360_Plugin::META_ATTACHMENT_ID, true);

        if (!$attachment_id) {
            self::redirect_with_error(__('A panorama image is required for this scene.', 'resort-360-view'), $scene_id);
        }

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page' => self::PAGE_SLUG,
                    'r360_notice' => 'saved',
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }

    /**
     * Delete a scene.
     */
    public static function handle_delete_scene(): void
    {
        $scene_id = isset($_GET['scene_id']) ? absint($_GET['scene_id']) : 0;

        if (!$scene_id || !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to delete this scene.', 'resort-360-view'));
        }

        check_admin_referer('r360_delete_scene_' . $scene_id);
        wp_delete_post($scene_id, true);

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page' => self::PAGE_SLUG,
                    'r360_notice' => 'deleted',
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }

    /**
     * Toggle active state.
     */
    public static function handle_toggle_scene(): void
    {
        $scene_id = isset($_GET['scene_id']) ? absint($_GET['scene_id']) : 0;

        if (!$scene_id || !current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to update this scene.', 'resort-360-view'));
        }

        check_admin_referer('r360_toggle_scene_' . $scene_id);

        $current = '1' === (string) get_post_meta($scene_id, R360_Plugin::META_ACTIVE, true);
        update_post_meta($scene_id, R360_Plugin::META_ACTIVE, $current ? '0' : '1');

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page' => self::PAGE_SLUG,
                    'r360_notice' => 'updated',
                ),
                admin_url('admin.php')
            )
        );
        exit;
    }

    /**
     * Return the area slug for a scene.
     *
     * @param int $scene_id Scene ID.
     * @return string
     */
    private static function get_scene_area_slug(int $scene_id): string
    {
        if (!$scene_id) {
            $terms = R360_Plugin::get_area_terms();
            return $terms ? $terms[0]->slug : 'resort';
        }

        $terms = wp_get_object_terms($scene_id, R360_Plugin::TAXONOMY);

        if (is_wp_error($terms) || empty($terms)) {
            return 'resort';
        }

        return $terms[0]->slug;
    }

    /**
     * Redirect to the admin page with an error.
     *
     * @param string $message  Error message.
     * @param int    $scene_id Optional scene ID.
     */
    private static function redirect_with_error(string $message, int $scene_id = 0): void
    {
        $args = array(
            'page' => self::PAGE_SLUG,
            'r360_error' => $message,
        );

        if ($scene_id) {
            $args['scene_id'] = $scene_id;
        }

        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }
}
