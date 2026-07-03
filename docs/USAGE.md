# Resort 360 View Usage Guide

## Add a 360 scene

1. Log in to WordPress Admin.
2. Open **360 Resort Views**.
3. Enter a **Display Title**, for example `Beach Cottage`.
4. Optionally enter a **Scene Slug**, for example `beach-cottage`.
5. Choose an **Area**:
   - Resort
   - Restaurant
   - Cottages
   - Amenities
6. Upload a 360 panorama image.
7. Set **Sort Order** if you want scenes to appear in a specific order.
8. Add an optional caption.
9. Keep **Active on frontend** checked.
10. Click **Add Scene**.

## Recommended image format

Use equirectangular 360 panorama images.

Recommended starting point:

```text
Format: JPG or WebP
Ratio: 2:1
Example size: 4096 x 2048
```

Very large images can slow down page loading. For most resort websites, a compressed JPG or WebP is best.

## Add all active 360 views to a page

Edit any WordPress page and add this shortcode:

```text
[resort_360]
```

This shows all active scenes grouped by area.

## Show one area only

Use the `area` filter:

```text
[resort_360 area="cottages"]
```

Available default area slugs:

```text
resort
restaurant
cottages
amenities
```

## Show one scene only

Use the scene slug:

```text
[resort_360 scene="beach-cottage"]
```

The scene slug is shown in the **Uploaded Scenes** table in WordPress Admin.

## Set viewer height

Use the `height` option:

```text
[resort_360 height="600"]
```

The plugin accepts heights from `280` to `900` pixels.

## Edit or deactivate a scene

1. Open **360 Resort Views**.
2. Find the scene in **Uploaded Scenes**.
3. Use **Edit** to update title, caption, area, status, or image.
4. Use **Deactivate** to hide the scene without deleting it.
5. Use **Delete** to permanently remove the scene record.

Deleting a scene removes the scene record. It does not delete the original uploaded media file from the WordPress Media Library.
