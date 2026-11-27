# HDWebmobile PDF Product Catalog

Build printable product catalogs and price lists from your WooCommerce products and save them as PDF from any browser.

- **WordPress.org:** https://wordpress.org/plugins/hdwebmobile-pdf-product-catalog/
- **Requires:** WordPress 6.9+, WooCommerce, PHP 7.4+
- **License:** GPLv2 or later

## Description

Wholesalers, distributors and shops with trade customers often need a catalog or price list they can email, print or hand out. HDWebmobile PDF Product Catalog builds one straight from your WooCommerce products, so it is always up to date.

Click **Open as PDF**: the catalog opens as a clean, print-ready page and your browser's print dialog appears. Choose "Save as PDF" and you have a branded PDF. No PDF software is installed on your server, which keeps the plugin small and fast.

### Features
* Several catalogs, for example one per season, brand or customer group
* Choose categories (or all), and whether to include out-of-stock products
* Show image, SKU, short description, price and stock status
* Grid layouts (2 or 3 per row) or a compact price list
* Order by category, name, SKU or price
* Cover page with your site logo, title, subtitle and date
* Contents page when grouped by category
* Your accent colour, page numbers, and an optional footer line on every page
* Optional private link to share a catalog with customers; it can be replaced at any time and is hidden from search engines

### Security by design
* Only published products that are visible in your shop are ever included: drafts, private, password-protected and hidden products never appear, even on a shared link.
* Shared links use a long random key that is checked in constant time; switching sharing off, deleting the catalog or making a new link stops the old one working.
* Only users who can manage WooCommerce can create, open or change catalogs, and every change is protected by a nonce. All text is escaped on output.

## Limitations

* The PDF is made by the browser's own "Save as PDF". The page footer and page numbers appear in Chrome and Edge; other browsers may leave them out.
* Up to 500 products and 20 catalogs.
* Prices are the prices the person opening the catalog would see in your shop.

## License

GPLv2 or later.
