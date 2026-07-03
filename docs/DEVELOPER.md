# Resort 360 View Developer Notes

## Plugin structure

```text
resort-360-view/
  resort-360-view.php
  includes/
    class-r360-plugin.php
    class-r360-storage.php
    class-r360-admin.php
    class-r360-frontend.php
  assets/
    css/
      admin.css
      frontend.css
    js/
      frontend.js
    vendor/
      pannellum/
        pannellum.css
        pannellum.js
```

Documentation is stored in:

```text
docs/
  INSTALLATION.md
  USAGE.md
  DEVELOPER.md
```

## Data model

The plugin registers:

```text
Custom post type: r360_scene
Taxonomy: r360_area
Shortcode: [resort_360]
```

Default taxonomy terms:

```text
resort
restaurant
cottages
amenities
```

Scene metadata:

```text
_r360_panorama_attachment_id
_r360_active
_r360_sort_order
_r360_caption
```

## Upload storage

Panorama files are uploaded through WordPress media handling and routed with an `upload_dir` filter during the upload request.

Target folder:

```text
wp-content/uploads/resort-360/{area-slug}/
```

The uploaded file remains a normal WordPress attachment, so `wp_get_attachment_url()` works on the frontend.

## Frontend rendering

The shortcode renderer queries active `r360_scene` posts, builds scene JSON, and renders:

- Area buttons.
- A panorama stage.
- Title and caption.
- Scene thumbnails.

Assets are enqueued only when `[resort_360]` renders.

The bundled `assets/vendor/pannellum/` files provide a small local `pannellum.viewer(...)` compatible viewer shim. This keeps the plugin self-contained and avoids a runtime CDN dependency.

## Security notes

Admin actions use:

- WordPress nonces.
- Capability checks.
- `sanitize_text_field()`, `sanitize_title()`, and `sanitize_textarea_field()`.
- WordPress media validation with `wp_check_filetype_and_ext()`.

Allowed panorama MIME types:

```text
image/jpeg
image/png
image/webp
```

## Shortcode examples

```text
[resort_360]
[resort_360 area="restaurant"]
[resort_360 scene="beach-cottage"]
[resort_360 area="cottages" height="600"]
```

## Maintenance

- Keep customizations inside the plugin folder.
- Do not edit uploaded files directly in `wp-content/uploads/resort-360/`.
- For a production website, test image sizes and compression before uploading many scenes.
- If replacing the bundled viewer with the full Pannellum library later, keep the same frontend shortcode contract and scene JSON shape.
