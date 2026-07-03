<?php
/**
 * Panorama upload handling.
 *
 * @package Resort360View
 */

if (!defined('ABSPATH')) {
    exit;
}

class R360_Storage
{
    /**
     * Area slug used while WordPress computes the upload path.
     *
     * @var string|null
     */
    private static $upload_area_slug = null;

    /**
     * Upload a panorama image into the structured resort-360 folder.
     *
     * @param string $field_name File input field name.
     * @param string $area_slug  Scene area slug.
     * @param int    $post_id    Parent scene ID.
     * @return int|WP_Error Attachment ID or error.
     */
    public static function upload_panorama(string $field_name, string $area_slug, int $post_id)
    {
        if (empty($_FILES[$field_name]['name'])) {
            return new WP_Error('r360_no_file', __('No panorama image was selected.', 'resort-360-view'));
        }

        if (!current_user_can('upload_files')) {
            return new WP_Error('r360_upload_denied', __('You do not have permission to upload files.', 'resort-360-view'));
        }

        $file = $_FILES[$field_name];
        $file_type = wp_check_filetype_and_ext($file['tmp_name'], $file['name']);
        $allowed_mimes = array('image/jpeg', 'image/png', 'image/webp');

        if (empty($file_type['type']) || !in_array($file_type['type'], $allowed_mimes, true)) {
            return new WP_Error('r360_invalid_type', __('Please upload a JPG, PNG, or WebP panorama image.', 'resort-360-view'));
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $safe_area_slug = sanitize_title($area_slug);
        self::$upload_area_slug = $safe_area_slug;
        add_filter('upload_dir', array(__CLASS__, 'filter_upload_dir'));

        $attachment_id = media_handle_upload($field_name, $post_id);

        remove_filter('upload_dir', array(__CLASS__, 'filter_upload_dir'));
        self::$upload_area_slug = null;

        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }

        update_post_meta($attachment_id, '_r360_area_slug', $safe_area_slug);

        return (int) $attachment_id;
    }

    /**
     * Route uploads to /uploads/resort-360/{area-slug}.
     *
     * @param array $dirs WordPress upload directory data.
     * @return array
     */
    public static function filter_upload_dir(array $dirs): array
    {
        if (empty(self::$upload_area_slug)) {
            return $dirs;
        }

        $subdir = '/resort-360/' . self::$upload_area_slug;

        $dirs['subdir'] = $subdir;
        $dirs['path'] = $dirs['basedir'] . $subdir;
        $dirs['url'] = $dirs['baseurl'] . $subdir;

        return $dirs;
    }
}
