# R Property: WordPress Custom Property System

This repository contains a modular collection of PHP shortcodes and HTML/CSS/JS sections built to run through **WPCode Lite** on WordPress. You can build a custom real estate website without tying your project to a specific WordPress theme. Pair these snippets with **Elementor**, **Elementor Pro**, and **WPCode Lite** on any lightweight theme such as Hello Elementor.

## Core Engine (`r-property-listing.php`)

Install and activate [`r-property-listing.php`](r-property-listing.php) first. It powers the entire listing system by registering:

- Custom Post Type: `property`
- Taxonomies: `transaction_type`, `property_status`, `property_type`, `location`, `property_feature`
- Custom Meta Boxes: pricing (Freehold, Leasehold, Monthly, Yearly), Ref Code, specifications, certificate type, drag-and-drop gallery, internal admin Note, and WhatsApp/Email CTA defaults
- Admin list columns and admin search support for Ref Code (`_rprop_ref_code`) and Note (`_rprop_admin_note`)
- Gallery shortcode: `[rprop_gallery]`

## Requirements

- WordPress with any lightweight theme (Hello Elementor recommended)
- **WPCode Lite** (free plugin) to inject PHP and HTML snippets
- **Elementor** and **Elementor Pro** (Theme Builder for Single Property, Archive, Search Results, and pages)

## Module & Shortcode Reference

### PHP Snippets (WPCode Lite)

| File | Shortcode(s) | Purpose |
| --- | --- | --- |
| `r-property-listing.php` | `[rprop_gallery]` | Core CPT, taxonomies, meta boxes, admin columns, admin search, and gallery slider |
| `r-property-search-bar.php` | `[rprop_search_bar]`, `[rprop_search]` | Homepage and in-page search bar with Buy/Rent toggle, taxonomy/price/bedroom/feature filters, and frontend Ref Code search |
| `r-property-catalog.php` | `[rprop_catalog]`, `[rprop_grid]` | Filterable property catalog grid with multi-pricing tabs and WhatsApp CTA |
| `r-property-summary.php` | `[rprop_summary]` | Sticky single-property summary card, pricing tabs, WhatsApp/Email CTA with property link, share menu, ROI estimation modal, and printable Property Sheet |
| `r-property-specification.php` | `[rprop_specification]`, `[rprop_specifications]` | Property specification grid |
| `r-property-location-facilities.php` | `[rprop_location_facilities]`, `[rprop_map_facilities]` | Interactive Leaflet and OpenStreetMap map with features list (no Google Maps API key required) |
| `r-property-video.php` | `[rprop_video]`, `[rprop_video_tour]` | Framed video tour supporting YouTube, Shorts, Instagram Reels, TikTok, and WP Media Library videos |
| `r-property-similar.php` | `[rprop_similar]`, `[rprop_similar_listings]` | Similar properties section |
| `r-property-latest.php` | `[rprop_latest_properties]`, `[rprop_latest]` | Latest listings grid |
| `r-property-top-locations.php` | `[rprop_top_locations]` | Top locations showcase |
| `r-property-contact.php` | `[rprop_contact]`, `[rprop_contact_form]` | Contact section with WhatsApp inquiry form |
| `r-property-home-posts.php` | `[rprop_home_posts]`, `[rprop_blog_grid]` | Homepage blog and articles grid |
| `r-property-articles.php` | `[rprop_articles]`, `[rprop_posts_grid]` | Articles archive and catalog grid |
| `r-property-related-posts.php` | `[rprop_related_posts]` | Related blog posts |

### HTML/CSS/JS Sections

Paste these directly into Elementor HTML widgets or WPCode HTML snippets:

| File | Purpose |
| --- | --- |
| `r-property-dynamic-header.html` | Dynamic transparent/sticky header with mobile drawer and search anchor |
| `foto-hero.html` | Hero background image slider |
| `r-property-about-collage.html` | About section photo collage |
| `r-property-counter.html` | Animated stats counter |
| `r-property-services.html` | Services grid section |
| `r-property-sell-banner.html` | Sell your property CTA banner |

## Setup Guide

1. Install and activate **WPCode Lite**, **Elementor**, and **Elementor Pro**.
2. Create a new **PHP Snippet** in WPCode Lite, paste the contents of `r-property-listing.php`, set it to **Run Everywhere**, and activate it.
3. Open **Settings > Permalinks** in WordPress and click **Save Changes** to flush rewrite rules for the `property` post type.
4. Add the remaining `.php` files you need as separate PHP Snippets in WPCode Lite and activate them.
5. Place the shortcodes inside Elementor pages and Elementor Pro Theme Builder templates (Single Property, Property Archive, and Search Results).
6. Paste any `.html` sections into Elementor HTML widgets where needed.

## Customization Notes

Replace these default brand values with your own before launching a client site:

- WhatsApp number (`6281212121482`) and email address (`hello@property-r.com`) in `r-property-listing.php`, `r-property-summary.php`, `r-property-similar.php`, `r-property-contact.php`, `r-property-dynamic-header.html`, and `r-property-sell-banner.html`
- Office address in `r-property-contact.php`
- Social media links and logo URL in `r-property-dynamic-header.html` and `r-property-summary.php`
- Sample image URLs in `foto-hero.html`, `r-property-about-collage.html`, and `r-property-top-locations.php`
