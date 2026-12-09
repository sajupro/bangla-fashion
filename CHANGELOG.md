# Changelog

All notable changes to this theme are listed here. Versions follow [Semantic Versioning](https://semver.org/).

## 0.4.3 — 2026-12-09

- Phone search: tapping the search box opens a full-screen panel under the header with a close (✕) button. Keywords come first, then products in a swipe row.
- Live results show Suggestions, Collections (matching categories) and Related products, with a full-width "See all results" button on phones.
- Search product cards have a round bag button: simple products go straight to the cart (the cart drawer opens), others open the product page.

## 0.4.2 — 2026-12-09

- Phone header: menu button and logo on the left, store, account and cart icons on the right, and a full-width search box underneath. When scrolling, only that icon row and search stay at the top.

## 0.4.1 — 2026-12-09

- Header search: removed the category dropdown; the search box is a single pill.

## 0.4.0 — 2026-12-09

- Shop and category pages: five-column grid (four, three, two on smaller screens), full width, 20 products a page.
- Toolbar: Filter button and product count on the left, "Sort by" pill on the right.
- Filter drawer from the left with open/close sections: Availability (in stock, out of stock, on sale, with counts), Price (highest price, two-handle slider and min/max fields), Category, Colour, Size and Brand, and a full-width Apply button.
- Cart drawer: the header cart icon opens a drawer from the right (instead of the cart page) with the announcement, item list with −/+ and remove, a free-delivery progress bar, "Pair well with" products, Order note, Delivery charge and Coupon tabs, the estimated total, and View cart / Check out buttons. It also opens after adding to cart. New setting: Free delivery from (amount).
- Sale prices show first in red with the old price struck through.
- Search panel: clicking the header search outlines it, adds a close button and drops a panel under the header with the most popular products and keywords (Customize → Bangla Fashion → Header → Popular search keywords).
- Live search: results appear while typing (related products, "See all results" button and suggestions), with a Clear button in the field and a dimmed page behind the panel.
- Sort options in Bangla when Bangla labels are on.
- Product cards: small uppercase category label and colour swatches (up to four, then +N).

## 0.3.2 — 2026-12-09

- Sticky header: after scrolling, only the main row stays, with a menu button beside the logo. On desktop the button drops the category row down inside the header and turns into a close button; on phones it opens the side menu. The page does not jump when the header changes.

## 0.3.1 — 2026-12-09

- Header fix: the menu button no longer shows on desktop, so logo, search, store, account and cart sit in one row. Larger logo and wider search.

## 0.3.0 — 2026-12-09

Nisha Cloth Store brand and a closer storefront layout.

- Colours and fonts now come from GeneratePress Global Colors and Typography (Customizer), so the whole site shares one palette: Nisha Red, Charcoal, Coral, Blush and Cream.
- New three-row header: dark top bar (links, announcement, social icons); logo, pill search with a category picker, "Find our store", sign in and a round cart with a count badge; category menu with dropdowns and a highlighted sale link (shows products on sale). New settings: header logo, store link, sale link text and a Top bar links menu.
- Homepage: hero grid banner (one large photo tile and two beside it, text on the photo), a row of category cards, promo band as a rounded panel, product tabs with underline style, "Shop the look", a values section with heading, reviews and a WhatsApp band with the brand's cloth drapes.
- Store labels in Bangla or English (Bangla Fashion → Header → Labels), including Bangla add-to-cart buttons.
- Wider page (1600px) and tighter section spacing.

## 0.2.0 — 2026-12-09

Storefront design.

- New header: announcement bar with phone number, logo, product search, account and cart with a live item count, and a bar of product categories. On phones the categories and menu open in a side drawer.
- New homepage (front page): hero slides with your own photo or a collage of product photos, an optional promo code band with countdown, category tiles, product tabs (New arrivals, Best sellers, On sale, Our picks), a benefits strip, "Shop the look", customer reviews and a WhatsApp help band. Sections without content hide themselves.
- New product cards: one badge (sale percentage, Best choice or New), a second photo on hover, the category above the name, and a four-column grid on desktop, three on tablets and two on phones.
- New footer: benefits strip, about text, social links, Shop and Help link columns (menus or automatic), and contact details.
- Restyled shop, product and cart buttons, tabs and pagination.
- Everything is set under Appearance → Customize → Bangla Fashion, and the header, homepage and footer can each be switched off to get the GeneratePress versions back.

## 0.1.0 — 2026-12-09

First release.

- Self-hosted Noto Sans Bengali with clear Bangla numerals, Bangla-friendly line height, also loaded in the block editor.
- Checkout for Bangladesh (block and classic): one Full name field, District before Area/Thana, no company, second address line or postcode.
- Bangladeshi mobile number check, saved as `01XXXXXXXXX`.
- District names in English, Bangla or both.
- Optional Bangla digits in prices.
- WooCommerce → Bangladesh delivery: one-click Inside Dhaka / Outside Dhaka shipping zones.
- Fabric & care fields and tab, and a size guide tab from any page.
- "Order on WhatsApp" button with the chosen variation, and an optional floating chat button.
- Custom footer text in place of "Built with GeneratePress".
- Updates from GitHub releases, with a release workflow that builds `bangla-fashion.zip`.
