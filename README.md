# Magento Product 360 View for Magento 2

`Ansyori_Product360` adds a simple 360-degree product image viewer to the Magento 2 product detail page and provides an admin interface to manage the frame sequence from the product edit form.

Repository: `https://github.com/anzmage/magento-product-360-view`

## Features

- Adds a dedicated `Product Images 360 view` section in the product edit page
- Supports image upload, delete, sort, and alt text management for 360 frames
- Renders a lightweight 360 viewer on the product detail page
- Supports mouse wheel rotation
- Supports drag interaction for frame-by-frame rotation
- Supports previous and next navigation buttons
- Stores frame data in a product attribute

## Requirements

- Magento 2
- PHP 8.1 or higher

## Installation

Install the module in your Magento codebase, for example under:

```bash
app/code/Ansyori/Product360
```

If you are installing it as a package, make sure Composer can autoload the module.

Enable the module and run Magento setup commands:

```bash
php bin/magento module:enable Ansyori_Product360
php bin/magento setup:upgrade
```

If your store is in production mode, also deploy static assets:

```bash
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```

In developer mode, `setup:upgrade` and cache clean/flush are usually enough.

## Usage

### Admin

1. Open a product in the Magento admin panel.
2. Find the `Product Images 360 view` section.
3. Upload the frame images in the correct sequence.
4. Drag and reorder the frames if needed.
5. Save the product.

For best results, upload a full image sequence with consistent angle steps, dimensions, and background.

### Storefront

When 360 images are available for a product, the module displays a viewer in the product media area on the product detail page.

Customers can interact with it by:

- scrolling the mouse wheel
- dragging left or right
- clicking the previous and next buttons

## Notes

- This module stores 360 frame data in the `product_360_view` product attribute.
- The module is designed for image sequences only.
- Do not enable this module together with another module that uses the same product attribute and frontend output for 360 images unless you intentionally merge them.

## Package Information

- Module name: `Ansyori_Product360`
- Composer package: `anzmage/module-product-360-view`
- License: MIT
