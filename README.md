# Bangla Fashion

A GeneratePress child theme for WooCommerce fashion and clothing stores in Bangladesh.

![Bangla Fashion](screenshot.png)

## What it adds

| Feature | What it does |
| --- | --- |
| **Storefront design** | A fashion-shop header (announcement bar, product search, account, cart count, category bar, phone drawer), a homepage built from your products (hero slides, promo code countdown, category tiles, product tabs, benefits, "Shop the look", reviews, WhatsApp help band), product cards with sale-percentage badges and hover photos, and a full footer. Header, homepage and footer can each be switched off. |
| **Bangla font, hosted locally** | Noto Sans Bengali (variable weight, SIL OFL) with clear Bangla numerals and the ৳ sign. No requests to Google. Line height and spacing suit Bengali script. Also used in the block editor. |
| **Checkout for Bangladesh** | One "Full name" field, District (all 64) before Area/Thana, a "Full address" line, and no company, second address line or postcode. Works with both the block Checkout and the classic shortcode checkout. |
| **Mobile number check** | Accepts `01XXXXXXXXX`, `+8801XXXXXXXXX`, spaces, dashes and Bangla digits, rejects anything else, and saves the number as `01XXXXXXXXX`. Applies only to Bangladesh billing addresses. |
| **Bangla district names** | `Dhaka (ঢাকা)`, `ঢাকা` or `Dhaka`. The district codes stay the same, so orders and shipping zones are unaffected. |
| **Bangla digits in prices** (optional) | `৳১,২৫০` on shop and product pages and in emails. Admin screens keep English digits. |
| **Inside / outside Dhaka delivery** | WooCommerce → **Bangladesh delivery** creates the two shipping zones in one click. Existing zones are kept. |
| **Fabric & care tab** | Fabric and care-instruction fields on each product, shown in their own tab. |
| **Size guide tab** | Pick any page as your size chart; it shows as a tab on every product. |
| **WhatsApp ordering** | "Order on WhatsApp" on product pages, with the chosen size or colour added to the message, plus an optional floating chat button. |
| **Footer text** | Replaces "Built with GeneratePress" with your own text. |
| **Updates from GitHub** | New releases appear under Dashboard → Updates like any other theme. No token or extra plugin needed. |

All settings are under **Appearance → Customize → Bangla Fashion**.

### Setting up the storefront

- **Homepage**: set a static front page under **Settings → Reading** (any page; its content is replaced by the storefront sections while **Use the Bangla Fashion homepage** is on).
- **Hero slides**: **Customize → Bangla Fashion → Homepage: hero slides**. Up to three slides, each with a photo, heading, text and button. A slide without a photo shows a collage of your product photos.
- **Category bar**: shows your product categories automatically. To choose the links yourself, assign a menu to **Category bar (Bangla Fashion header)** under **Appearance → Menus**; its sub-items open as dropdowns.
- **Footer columns**: automatic too, or assign menus to **Footer: Shop column** and **Footer: Help column**.
- **Badges**: sale products show their discount (`-25%`), featured products show **Best choice**, and products added in the last 30 days show **New** (change or turn off under **Homepage**).
- Category photos come from each category's thumbnail, or else its newest product.

## Requirements

- WordPress 6.5 or newer, PHP 7.4 or newer
- [GeneratePress](https://wordpress.org/themes/generatepress/) (the parent theme). GP Premium is optional.
- WooCommerce 9.9 or newer for the shop features. Without WooCommerce, the theme still works as a Bangla-ready GeneratePress child theme.

Tested with WordPress 7.2, WooCommerce 11.3.1 and GeneratePress 3.6.1.

## Install

1. Install and keep **GeneratePress** (you don't need to activate it).
2. Download `bangla-fashion.zip` from the [latest release](https://github.com/sajupro/bangla-fashion/releases/latest). Use the file attached to the release, not GitHub's "Source code" download, whose folder name changes with every version.
3. Go to **Appearance → Themes → Add New → Upload Theme**, upload the ZIP and activate it.
4. Open **Appearance → Customize → Bangla Fashion** and set your WhatsApp number and size guide page.
5. Optional: open **WooCommerce → Bangladesh delivery** to set inside and outside Dhaka delivery charges.

Recommended WooCommerce settings: in the Checkout block, set the phone number field to **Required**.

## Updates

The theme checks this repository's latest GitHub release about twice a day. The repository is public, so no token is needed. To check straight away, click **Check again** on **Dashboard → Updates**. To install updates automatically, turn on auto-updates for the theme under **Appearance → Themes**.

GitHub allows 60 update checks per hour per IP address without a token, and the theme uses about two a day. If your host shares one IP address with many busy sites and checks still fail, you can add a token to `wp-config.php`:

```php
define( 'BANGLA_FASHION_GITHUB_TOKEN', 'github_pat_…' ); // read-only, public repositories
```

## Releasing a new version

1. Change `Version:` in `style.css` (for example `0.1.1`) and add a section to `CHANGELOG.md`.
2. Commit and push to `main`.
3. On GitHub, create a release with the tag `v0.1.1` and publish it.

The **Release** workflow checks that the tag matches `style.css`, checks the PHP for syntax errors, builds `bangla-fashion.zip` (leaving out `.github/` and `tests/`) and attaches it to the release. Sites pick it up within 12 hours.

## Development

```text
style.css                     Theme header only
functions.php                 Loads the modules below
inc/
  helpers.php                 Settings, Bangla digits, phone numbers, WhatsApp links
  customizer.php              Appearance → Customize → Bangla Fashion
  setup.php, fonts.php        Stylesheet and self-hosted font
  footer.php, whatsapp.php    Footer text, WhatsApp buttons
  storefront/                 Header, footer, homepage sections, product cards, their Customizer settings
  updater.php                 Updates from GitHub releases
  woocommerce/                Checkout, districts, prices, product tabs, delivery zones
assets/
  css/theme.css               Bangla typography, checkout, WhatsApp styles
  css/storefront.css          Storefront design (colours are custom properties in :root)
  js/whatsapp.js              Adds the chosen size/colour to the WhatsApp message
  js/storefront.js            Menu drawer, hero slider, product tabs, countdown
templates/home.php            Storefront homepage template
  fonts/                      Noto Sans Bengali subsets + OFL licence
tests/feature-tests.php       Feature tests (not included in the release ZIP)
```

Run the feature tests against a **throwaway** WordPress site that has WooCommerce, GeneratePress and this theme active. They create products and pages and replace all shipping zones:

```sh
WP_PATH=/path/to/wordpress php tests/feature-tests.php
```

## Known limits

- In the block Cart and Checkout, prices keep English digits, because WooCommerce formats them in the browser. Shop pages, product pages, the classic cart and checkout, and emails use Bangla digits when the option is on.
- The Bangladesh delivery page creates zones but never edits or deletes them. To change charges later, use WooCommerce → Settings → Shipping.

## Licence

Theme code: Apache License 2.0 (see `LICENSE`). Noto Sans Bengali: SIL Open Font License 1.1 (see `assets/fonts/OFL.txt`).
