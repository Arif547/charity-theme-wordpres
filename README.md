# Charity

A WordPress starter theme for charity and nonprofit sites built on
Elementor + WooCommerce. It ships the infrastructure most custom themes
end up rebuilding — a visual Theme Builder, a WooCommerce checkout and
customer-account system, a contact form with an admin inbox, and a
library of 27 generic Elementor widgets — with deliberately plain,
unstyled defaults so the site can be branded from the Elementor Style
tab instead of by editing CSS.

## Installation

1. In WordPress: **Appearance → Themes → Add New → Upload Theme**.
2. Choose `charity.zip`, click **Install Now**, then **Activate**.
3. Install the required plugins from **Charity → Demo Content**
   (one-click installer for Elementor and WooCommerce).

## Requirements

- WordPress 6.2+
- PHP 7.4+
- [Elementor](https://wordpress.org/plugins/elementor/) (free) — the widgets
- [WooCommerce](https://wordpress.org/plugins/woocommerce/) — checkout and account features

## What's included

### Theme Builder (`inc/theme-builder.php`)

The theme's own template engine — **no Elementor Pro required**. Build a
Header, Footer, Single Post, Archive, Blog Archive, Search, 404, Checkout,
Order Received or My Account template with Elementor, then choose exactly
where it applies via display conditions (entire site, a specific page, a
category, WooCommerce product/cart/checkout pages, and so on). Conditions
are scored by specificity, so the most specific published template wins.
When nothing matches, the theme's own default template is used.

### WooCommerce

- **Checkout** (`inc/checkout-render.php`) — a custom-laid-out checkout that
  still uses WooCommerce's own fields, gateways, coupon handling and order
  creation. Nothing about validation or payment is reimplemented.
- **Order Received** — a styleable thank-you page driven by native order data.
- **My Account** — Profile Settings and Security Settings panels, avatar
  upload, login logging with optional new-login email alerts, two-factor
  auth, email verification and Google sign-in.

### Elementor widgets (27)

Content and layout: Accordion, Badge, Blog (grid/slider), Content Slider,
Dual-Colour Heading, Inline Icon Text, Marquee, Nav Menu, Rotating Text,
Team, Testimonials, Timeline, Button.

Dynamic / Theme Builder: Archive Title, Post Content, Post Featured Image,
Post Terms, Term List, Post Comments, Search Results.

Account & checkout: Account Auth, Account Content, Account Sidebar, Header
Account, Checkout, Order Received.

Every widget can be switched off individually under
**Charity → Widget Manager** — a disabled widget is never even
loaded, not just hidden from the panel.

### Other

- **Contact Form widget** + a **Contact Submissions** admin inbox; every
  submission is stored before mail is attempted, so a broken mail server
  never loses a message.
- **Customizer** panel for typography, header, footer, blog archive and
  single-post options, with live preview.
- **Demo Content** importer scaffolding (One Click Demo Import) — ships
  empty, ready for this project's own demo export.
- RTL stylesheets and minified assets are generated for every stylesheet;
  `SCRIPT_DEBUG` serves the unminified sources.
- Translation-ready — text domain `charity`, `.pot` in `languages/`.

## Folder structure

```
charity/
├── style.css  functions.php
├── index.php  single.php  page.php  archive.php  search.php  404.php
├── header.php  footer.php  sidebar.php  comments.php
├── inc/
│   ├── theme-builder.php        Template engine + display conditions
│   ├── elementor-registry.php   Widget registry/loader + asset registration
│   ├── elementor-widgets/       The 27 widget classes
│   ├── checkout.php  checkout-render.php
│   ├── my-account.php  my-account-render.php
│   ├── customizer.php  admin-dashboard.php  widget-manager-admin.php
│   ├── contact-ajax.php  contact-submissions.php
│   ├── google-auth.php  two-factor-auth.php  email-verification.php
│   ├── structured-data.php  asset-delivery.php  demo-import.php
│   └── required-plugins.php  archive-search-404.php  elementor*.php
├── template-parts/
├── templates/
├── languages/
└── assets/css  assets/js  assets/images
```

## Notes

- `functions.php` wraps its main functions in `if ( ! function_exists() )`.
  Don't paste duplicate copies of `charity_assets()` or `charity_setup()` —
  that causes a "Cannot redeclare" fatal.
- Add a `screenshot.png` (1200×900) so the theme shows a preview tile.

