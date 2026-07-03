# Resort 360 View Plugin Installation

This plugin adds a WordPress Admin screen for uploading 360-degree resort panoramas and a shortcode for showing them on existing WordPress pages.

## Requirements

- WordPress 6.0 or newer.
- PHP 7.4 or newer.
- Administrator access to your WordPress dashboard.
- 360 panorama images in JPG, PNG, or WebP format.

## Install from a ZIP file

1. Zip the `resort-360-view` folder.
2. Log in to WordPress Admin.
3. Go to **Plugins > Add New Plugin > Upload Plugin**.
4. Choose the ZIP file.
5. Click **Install Now**.
6. Click **Activate Plugin**.

After activation, WordPress Admin will show a new menu item named **360 Resort Views**.

## Manual FTP/SFTP install

1. Upload the complete `resort-360-view` folder to:

   ```text
   wp-content/plugins/resort-360-view/
   ```

2. Log in to WordPress Admin.
3. Go to **Plugins**.
4. Activate **Resort 360 View**.

## Folder created for uploads

When you upload scenes, the plugin stores panorama images under:

```text
wp-content/uploads/resort-360/{area-slug}/
```

Examples:

```text
wp-content/uploads/resort-360/resort/
wp-content/uploads/resort-360/restaurant/
wp-content/uploads/resort-360/cottages/
wp-content/uploads/resort-360/amenities/
```

These files are also registered in the WordPress Media Library.
