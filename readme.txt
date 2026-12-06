=== HDWebmobile PDF Product Catalog ===
Contributors: htrxuan
Donate link: https://paypal.me/htrxuan/20
Tags: pdf catalog, product catalog, price list, print catalog, b2b
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
Requires Plugins: woocommerce
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build printable product catalogs and price lists from your WooCommerce products, filter by category, and save them as PDF from any web browser.

== Description ==

Wholesalers, distributors and shops with trade customers often need a catalog or price list they can email, print or hand out. HDWebmobile PDF Product Catalog builds one straight from your WooCommerce products, so it is always up to date.

Click **Open as PDF**: the catalog opens as a clean, print-ready page and your browser's print dialog appears. Choose "Save as PDF" and you have a branded PDF. No PDF software is installed on your server, which keeps the plugin small and fast.

= Features =
* Several catalogs, for example one per season, brand or customer group
* Choose categories (or all), and whether to include out-of-stock products
* Show image, SKU, short description, price and stock status
* Grid layouts (2 or 3 per row) or a compact price list
* Order by category, name, SKU or price
* Cover page with your site logo, title, subtitle and date
* Contents page when grouped by category
* Your accent colour, page numbers, and an optional footer line on every page
* Optional private link to share a catalog with customers; it can be replaced at any time and is hidden from search engines

= Technical & Security Highlights =
* Only published products that are visible in your shop are ever included: drafts, private, password-protected and hidden products never appear, even on a shared link.
* Shared links use a long random key that is checked in constant time; switching sharing off, deleting the catalog or making a new link stops the old one working.
* Only users who can manage WooCommerce can create, open or change catalogs, and every change is protected by a nonce. All text is escaped on output.
* **HPOS compatible.** Declared compatible with WooCommerce High-Performance Order Storage. Order data, where used, goes through the WooCommerce order API.

= Scope & Limitations =
* The PDF is made by the browser's own "Save as PDF". The page footer and page numbers appear in Chrome and Edge; other browsers may leave them out.
* Up to 500 products and 20 catalogs.
* Prices are the prices the person opening the catalog would see in your shop.

== External services ==

This plugin can connect to the WordPress.org Plugin Directory API (api.wordpress.org), but only after an administrator clicks "Look up on WordPress.org" on the WooCommerce > HDWebmobile page. The lookup asks which plugins by the author "htrxuan" are listed on WordPress.org, so newly released HDWebmobile plugins can be installed from that page. It runs at most twice a day, only while an administrator who can install plugins views that page, and it can be turned off again with "Stop looking up". The request contains only the author name, plus the information WordPress sends with every request (your site's address and WordPress version in the user agent). No store, order or customer data is sent. WordPress.org privacy policy: https://wordpress.org/about/privacy/

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/hdwebmobile-pdf-product-catalog` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress. WooCommerce must already be installed and active.
3. Go to **WooCommerce > HDWebmobile > PDF Catalogs** and click **Add catalog**.

== How to Use ==

= 1. Create a catalog =
Give it a title, pick categories and what to show, then choose a layout.

= 2. Make the PDF =
Click **Open as PDF**, then choose "Save as PDF" in the print dialog. Use **Preview** to look at it first.

= 3. Share it (optional) =
Tick "Share with customers" to get a private link you can send. Untick it, or make a new link, to stop the old one working.

== Frequently Asked Questions ==

= Do I need to install anything for PDFs? =
No. Every modern browser can save a page as PDF.

= Will my wholesale prices show? =
The catalog shows the prices the viewer would see in your shop, so a logged-in wholesale customer opening a shared link sees their own prices if your pricing plugin shows them in the shop.

== Screenshots ==

1. A catalog page in grid layout.
2. The compact price list.
3. The catalog editor.

== Changelog ==

= 1.0.0 =
* Initial release: printable catalogs and price lists with cover, contents, layouts, branding and private sharing links.
