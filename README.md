# WP HTML Sitemap

A human-readable HTML sitemap — all your pages and posts grouped by category — via the `[html_sitemap]` shortcode. Visitors can find content at a glance, and search engines get a crawlable overview of the whole site.

## Why

WordPress ships an XML sitemap for search engines, but visitors get nothing. A single sitemap page is the classic fix: one link in the footer that lists everything. This plugin builds it in one shortcode, with no page-builder widgets and no manual upkeep.

## Usage

1. Install and activate the plugin.
2. Create a page (e.g. "Sitemap") and add the shortcode:

   ```
   [html_sitemap]
   ```

3. Optionally link it from your footer menu.

## What it shows

- **Pages** — hierarchical list, in menu order (respects each page's Order field).
- **Posts by Category** — every category with its posts underneath, each category linked, with an optional post count `(N)`.

## Settings

**Settings → HTML Sitemap** controls the output:

- Show / hide the pages section and the posts section.
- Show / hide the post count next to each category.
- Exclude pages or categories by ID (comma-separated).
- Cache duration (default 12 hours) — the sitemap is cached in a transient and rebuilt automatically whenever a post, page or category changes, so saving settings or publishing content never leaves a stale sitemap.

## Notes

- Only published posts and non-empty categories are listed; drafts, private posts and empty categories are skipped.
- Output is fully escaped and uses your theme's typography — the plugin adds only a small scoped style block (list spacing, muted count colour).
- The shortcode takes no attributes; all display options live on the settings page, so the same shortcode can be reused on multiple pages with identical output.

## Requirements

- WordPress 5.8+
- PHP 7.4+

## License

GPL-2.0-or-later — see [LICENSE](LICENSE).
