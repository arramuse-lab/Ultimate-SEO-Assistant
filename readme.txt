=== Digitaluna Technical SEO Assistant – Site Speed, On-Page & Off-Page ===
Contributors: arramuse
Tags: seo, performance, core web vitals, sitemap, webp
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Maximize On-Page & Off-Page SEO with technical SEO, XML sitemaps, Core Web Vitals, native WebP, and PageSpeed & GTmetrix testing.

== Description ==

**Digitaluna Technical SEO Assistant** is a lightweight WordPress plugin designed to help your website maximize both **On-Page SEO** and **Off-Page SEO** performance. It combines essential technical SEO controls, frontend speed tuning, universal PHP image optimization, external search & social discoverability tools, and on-demand performance testing in one modular dashboard.

Built specifically for modern WordPress (6.9+), it integrates with WordPress core APIs — including the Settings API, Core XML Sitemaps, and the native template enhancement output buffer — without adding page caching conflicts, custom REST API endpoints, or third-party telemetry.

By [Komara](https://www.digitaluna.co.id/) & Cahyono Adi Putra

*Note: Digitaluna Technical SEO Assistant is an independent open-source plugin and is not affiliated with or endorsed by Google, YouTube, or GTmetrix.*

= Built for On-Page & Off-Page SEO =

* **On-Page SEO & Technical Foundation:** Optimize every page for search engines and users with dynamic title and meta description templates, a per-post SEO metabox with live Google snippet previews, custom canonical URLs, `noindex`/`nofollow` directives, connected Schema.org `@graph` JSON-LD structured data, WordPress Core XML Sitemap enhancements, and Core Web Vitals tuning (HTML/CSS minification, script defer/delay, LCP hero preloading, CLS dimension fixes, and native WebP delivery).
* **Off-Page SEO & External Visibility Readiness:** Strengthen how your website performs across external platforms, social shares, and referring backlinks with rich Open Graph and Twitter/X Cards for higher link-share CTR, structured `Organization`/`Person` Knowledge Graph entity markup, clean canonical consolidation to protect backlink equity, multi-engine webmaster verification (Google Search Console, Bing, Yandex, Pinterest, Baidu), one-click XML sitemap submission, and 28-day Search Console performance tracking (clicks, impressions, CTR, average position, and top queries).

= Key Features =

* **Google Search Console & Webmaster Verification:** Add HTML `<meta>` site verification tags for Google Search Console, Bing, Yandex, Pinterest, and Baidu. Optionally enable dynamic `robots.txt` rules via the WordPress `robots_txt` filter (with auto-resolved `home_url()` sitemap links, `blog_public` visibility respect, physical file conflict detection, live output preview, and a copyable standalone PHP snippet) or connect your own self-hosted Google Cloud OAuth 2.0 credentials for one-click XML sitemap submission and 28-day Search Performance metrics (clicks, impressions, CTR, position, and top queries).
* **Search Appearance & Technical SEO:** Configure dynamic title and meta description templates, title separators, a per-post SEO metabox with live search snippet preview, Schema.org `@graph` JSON-LD structured data (Organization/Person, WebSite, WebPage, BlogPosting, and BreadcrumbList), Open Graph and Twitter Card tags, and archive/post-type `noindex` rules. Automatically yields to Yoast SEO, Rank Math, All in One SEO, SEOPress, or The SEO Framework when active.
* **WordPress Core XML Sitemap Enhancements:** Opt-in controls built directly on top of WordPress Core XML Sitemaps (`wp-sitemap.xml`) using native `wp_sitemaps_*` filters. Select included post types and taxonomies, toggle the author sitemap, exclude specific post IDs or `noindex` content, set maximum URLs per sitemap, and apply a clean browser stylesheet without overriding permalink behavior or conflicting with other SEO plugins.
* **Environment & Server Rules:** Optional Apache/LiteSpeed `.htaccess` rules for GZIP compression (`mod_deflate`), browser caching (`mod_expires`, immutable `Cache-Control`, clean ETag), HTTP Keep-Alive, and HTTPS 301 redirects, plus same-domain mixed-content URL upgrades, static asset CDN URL rewriting, per-area WordPress Heartbeat API intervals, and scheduled or on-demand Database Maintenance.
* **Frontend Optimization:** Pure-PHP HTML and CSS minification (generated CSS stored in `wp-content/uploads/digitaluna-technical-seo-assistant/`), inline small local CSS (<= 4 KB) via `wp_add_inline_style()`, optional CSS combining with preload hints, render-blocking JavaScript deferral, user-interaction delay for non-critical third-party scripts, Google Fonts stylesheet combining (`font-display=swap` + core resource hints), local font preloading, DNS prefetch hints, query string removal, and WordPress bloat cleanup (emojis, oEmbed, logged-out frontend Dashicons, unnecessary `<head>` tags).
* **Universal Media Optimization:** Browser-native lazy loading (`loading="lazy"`) with above-the-fold LCP hero image protection (`fetchpriority="high"`), automatic LCP hero `<link rel="preload" as="image">`, automatic missing `width`/`height` attributes to reduce Cumulative Layout Shift (CLS), lightweight clickable YouTube facades, maximum upload image width limits, PHP GD/Imagick image compression, and native WebP conversion with `<picture>` or `.htaccess` delivery — no external CLI binaries required.
* **Performance & Core Web Vitals Testing (PageSpeed Insights & GTmetrix):** Run on-demand or scheduled performance and structure tests using Google PageSpeed Insights v5 (Lighthouse lab metrics + real-user CrUX field data including INP) or the optional GTmetrix REST API v2.0 (global server locations, connection throttling, and ad blocking). Track letter grades (A-F), Performance and Structure scores, waterfall resource summaries, a 16-point optimization readiness checklist, inline SVG historical trend charts, regression email alerts, weekly performance digests, and CSV exports.
* **Tools & WP-CLI:** Portable JSON settings export and import (automatically excluding API keys and OAuth secrets), one-click settings reset, clean uninstall, and `wp digitaluna-technical-seo-assistant` WP-CLI commands.

= How to Configure and Use =

1. After activating the plugin, open **SEO Assistant** in your WordPress admin sidebar to review the **Dashboard** summary.
2. **Search Console tab:** Paste your HTML verification meta tag (or token) for Google, Bing, Yandex, Pinterest, or Baidu and save. Optionally enable **Dynamic robots.txt Output** (or copy the standalone Code Snippets / MU-plugin snippet) and connect your own Google Cloud OAuth 2.0 Client ID and Secret to authorize direct sitemap submission and 28-day search analytics.
3. **Search Appearance tab:** Choose your title separator, homepage and single-post title/description templates, Knowledge Graph organization/person details, and archive `noindex` preferences. When editing any post or page, use the **Digitaluna Technical SEO Assistant - Search Appearance** metabox to customize individual titles, descriptions, canonical URLs, or `noindex`/`nofollow` flags.
4. **XML Sitemap tab:** Enable **Enhance WordPress Core XML Sitemap** if you want to customize which post types, taxonomies, users, and post IDs appear in WordPress's built-in `wp-sitemap.xml`. (If you already run another SEO plugin, Digitaluna Technical SEO Assistant yields automatically.)
5. **Environment, Frontend, and Media tabs:** Enable only the optimizations your hosting stack needs (for example, HTML/CSS minification, script deferral, WebP generation, or database cleanup) and save each tab. Use the **Clear CSS** button in the header whenever you want to regenerate minified CSS files.
6. **PageSpeed & GTmetrix tab:** Enter any public URL from your site, choose **PageSpeed Insights** (works out of the box) or **GTmetrix API v2.0** (requires your own GTmetrix API key), select Mobile or Desktop, and click **Analyze Page**. Optionally configure scheduled monitoring, regression email alerts, and weekly digests.
7. **Tools tab:** Export your settings as JSON to reuse on another site, import a configuration snapshot, or reset all settings to clean defaults.

== Installation ==

*Tip: See **Screenshot 10** in the Screenshots section for a visual step-by-step installation walkthrough inside the WordPress Admin dashboard.*

= Minimum Requirements =

* **WordPress:** 6.9 or higher (tested up to 7.2)
* **PHP:** 7.4 or higher (tested up to PHP 8.3)
* **Image Extension (Optional):** PHP `GD` or `Imagick` with WebP support (only needed for native image compression and WebP conversion)
* **Write Access (Optional):** Writable `.htaccess` on Apache/LiteSpeed servers if you enable optional `.htaccess` rules, and writable `wp-content/uploads/` for minified CSS generation

= Method 1: Automatic Installation from WordPress Admin (Recommended) =

1. Log in to your WordPress Admin dashboard and navigate to **Plugins -> Add New Plugin**.
2. Type **Digitaluna Technical SEO Assistant** into the **Search plugins...** box.
3. Locate **Digitaluna Technical SEO Assistant** by Komara and click **Install Now**.
4. Once installation completes, click **Activate**.
5. Click **Settings** under the plugin name (or open **SEO Assistant** in the WordPress admin sidebar).

= Method 2: Manual Upload via WordPress Admin (ZIP File) =

1. Download the `digitaluna-technical-seo-assistant.zip` archive from WordPress.org or the GitHub Releases page.
2. In your WordPress Admin dashboard, go to **Plugins -> Add New Plugin** and click **Upload Plugin** at the top of the screen.
3. Click **Choose File**, select `digitaluna-technical-seo-assistant.zip`, and click **Install Now**.
4. When the upload finishes, click **Activate Plugin**.

= Method 3: Manual Installation via FTP / SFTP or WP-CLI =

* **Via FTP / SFTP:** Extract `digitaluna-technical-seo-assistant.zip` locally, upload the entire `digitaluna-technical-seo-assistant` folder to `/wp-content/plugins/` on your server, then go to **Plugins -> Installed Plugins** and click **Activate**.
* **Via WP-CLI:** Run `wp plugin install digitaluna-technical-seo-assistant --activate` from your WordPress root directory.

= Recommended Post-Installation Checklist =

1. **Dashboard Overview:** Open **SEO Assistant** in your WordPress sidebar to verify PHP version, `GD`/`Imagick` WebP readiness, and `.htaccess` status.
2. **Search Console:** Paste your HTML verification tag for Google, Bing, Yandex, Pinterest, or Baidu (and optionally connect self-hosted Google OAuth 2.0 for one-click sitemap submission and 28-day analytics).
3. **Search Appearance & Auto-Yield:** Configure title templates, Schema.org `@graph` JSON-LD, and Open Graph / Twitter Cards. If you already use Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework, Auto-Yield prevents duplicate meta tags automatically.
4. **XML Sitemap, Environment, Frontend & Media:** Enable only the optimizations suited to your hosting stack (for example, Core XML Sitemap filters, HTML/CSS minification, JS defer/delay, LCP hero preload, or native WebP conversion).
5. **Purge Cache & Verify:** Clear any server, CDN, or page cache once after saving your settings, then run a baseline test in the **PageSpeed & GTmetrix** tab.

== Frequently Asked Questions ==

= Does Digitaluna Technical SEO Assistant include HTML page caching? =

No. Digitaluna Technical SEO Assistant intentionally omits full-page HTML caching so it works cleanly alongside any server-level cache (NGINX FastCGI, LiteSpeed, Cloudflare, Varnish) or dedicated caching plugin without conflicts.

= Will this conflict with Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework? =

No. Digitaluna Technical SEO Assistant automatically detects those five SEO plugins and yields duplicate SEO meta tags, Schema JSON-LD output, and XML sitemap filters automatically.

= Does Digitaluna Technical SEO Assistant require shell binaries like cwebp, jpegoptim, or Node.js? =

No. Image compression and WebP conversion run natively using standard PHP `GD` or `Imagick` extensions, and HTML/CSS minification runs in pure PHP.

= Does Digitaluna Technical SEO Assistant collect visitor data or send telemetry? =

No. The plugin collects zero telemetry and makes no background tracking calls. External API requests occur only when an administrator runs a test, enables scheduled monitoring, or authorizes Google Search Console.

== Screenshots ==

1. Dashboard Overview — SEO & Core Web Vitals Readiness summary, active module counters, server capabilities, media library stats, and latest performance score.
2. Google Search Console & Webmaster Verification — Multi-engine verification tags (Google, Bing, Yandex, Pinterest, Baidu), self-hosted OAuth 2.0 connection, one-click XML sitemap submission, and 28-day Search Performance analytics.
3. Search Appearance, Schema & Social Metadata — Dynamic title and meta description templates, live Google search preview, Schema.org `@graph` JSON-LD, Open Graph & Twitter/X Cards, and archive indexing controls.
4. WordPress Core XML Sitemap Controls — Opt-in native `wp_sitemaps_*` enhancements with selective post types and taxonomies, post ID exclusions, automatic `noindex` filtering, and active XML sitemap index overview.
5. Environment & Server Optimization — GZIP compression, browser caching, HTTP Keep-Alive, HTTPS enforcement, static CDN origin rewriting, Heartbeat API intervals, and scheduled or on-demand Database Maintenance.
6. Frontend Optimization — Pure-PHP HTML & CSS minification, inline small CSS, render-blocking JS deferral, user-interaction third-party script delay, Google Fonts combining, resource hints, and WordPress bloat cleanup.
7. Universal Media Optimization — Native lazy loading, above-the-fold LCP hero image preload, automatic `width`/`height` CLS dimensions, clickable YouTube facades, PHP GD/Imagick compression, and native WebP conversion.
8. PageSpeed Insights & GTmetrix Analyzer — Letter grade, Performance and Structure scores, Lab Core Web Vitals, Chrome UX Report (CrUX) real-user field data (including INP), waterfall payload summary, and historical SVG trend chart.
9. Per-Post Search Appearance Metabox — Live Google search result snippet preview, SEO title and meta description character counters, custom canonical URL, and `noindex`/`nofollow` toggles in the post editor.
10. Installation Walkthrough — Step-by-step guide to installing via WordPress.org Plugin Directory, ZIP upload, or WP-CLI, activating the plugin, and completing initial setup.

== Privacy ==

Digitaluna Technical SEO Assistant does not track visitors or send plugin telemetry. When an administrator runs a performance test or enables scheduled monitoring, only the configured public page URL (and test parameters) is transmitted to Google PageSpeed Insights v5 or GTmetrix REST API v2.0.

== External services ==

This plugin connects to external third-party services only when specific optional features are used or explicitly enabled by an administrator:

* **Google PageSpeed Insights API v5 (`https://www.googleapis.com/pagespeedonline/v5/runPagespeed`, report links to `https://pagespeed.web.dev`):** Used when an administrator runs a live performance test or enables Scheduled Performance Monitoring. Sends the requested public page URL, device strategy (`mobile` or `desktop`), and optional user-supplied Google API key to retrieve Lighthouse performance metrics and Chrome UX Report (CrUX) field data. Subject to [Google Terms of Service](https://policies.google.com/terms), [Google APIs Terms of Service](https://developers.google.com/terms), and [Google Privacy Policy](https://policies.google.com/privacy).
* **Google Search Console & Google OAuth 2.0 (`https://accounts.google.com`, `https://oauth2.googleapis.com`, `https://www.googleapis.com/webmasters/v3/`, `https://search.google.com/search-console`):** Optional integration used only when the site administrator enters their own Google Cloud OAuth 2.0 credentials and explicitly clicks Connect, Submit Sitemap, or Fetch 28-Day Stats. Sends OAuth tokens, the selected Search Console site URL, the XML sitemap URL, and search analytics query parameters. Subject to [Google APIs Terms of Service](https://developers.google.com/terms) and [Google Privacy Policy](https://policies.google.com/privacy).
* **GTmetrix REST API v2.0 (`https://gtmetrix.com/api/2.0/`):** Optional integration used only when the site administrator enters their own GTmetrix API key and selects the GTmetrix testing engine (manually or via scheduled monitoring). Sends the public page URL along with the selected test location, connection throttling profile, and ad-blocking preference to run web performance and structure tests. Subject to [GTmetrix Terms of Service](https://gtmetrix.com/terms-of-service.html) and [GTmetrix Privacy Policy](https://gtmetrix.com/privacy-policy.html).
* **YouTube Poster Thumbnails & Privacy-Enhanced Embeds (`https://i.ytimg.com`, `https://www.youtube-nocookie.com`):** Used on the frontend only when the administrator enables the optional YouTube Facade feature on pages that already contain YouTube video embeds. Visitor browsers fetch the poster image from `i.ytimg.com` and only load the embedded player from `youtube-nocookie.com` after the visitor clicks Play, transmitting the video ID and standard browser request metadata (such as IP address and User-Agent). Subject to [YouTube Terms of Service](https://www.youtube.com/t/terms) and [Google Privacy Policy](https://policies.google.com/privacy).
* **Google Fonts (`https://fonts.googleapis.com`, `https://fonts.gstatic.com`):** Used on the frontend only when the optional **Combine & Optimize Google Fonts** feature is enabled AND the active theme or another plugin already enqueues Google Fonts stylesheets. Digitaluna Technical SEO Assistant consolidates those existing font family requests into a single `fonts.googleapis.com` stylesheet with `display=swap` and adds a `preconnect` hint to `fonts.gstatic.com`; it never loads Google Fonts on sites that do not already enqueue them. Visitor browsers transmit standard HTTP request metadata to Google when fetching fonts. Subject to [Google Fonts API Terms of Service](https://developers.google.com/fonts/terms), [Google APIs Terms of Service](https://developers.google.com/terms), and [Google Privacy Policy](https://policies.google.com/privacy).

== Changelog ==

= 1.0.4 =
* Added opt-in **Dynamic `robots.txt` Rules** inside the **Search Console** tab powered by WordPress's `robots_txt` filter: outputs clean crawl directives and auto-resolved `home_url()` sitemap URLs (`wp-sitemap.xml` and `news-sitemap.xml`) without hardcoded domains or double trailing slashes, respects WordPress's *"Discourage search engines from indexing this site"* (`blog_public == 0`) setting, warns when a physical `robots.txt` file exists, displays a live copyable preview, and provides a ready-to-copy standalone PHP snippet for Code Snippets or MU-plugins.
* Updated the plugin `Author URI` header to `https://www.digitaluna.co.id`.
* Hardened JSON settings import handling to decode raw unslashed JSON prior to per-field schema sanitization (preventing `sanitize_textarea_field()` from corrupting valid JSON payloads).
* Hardened PageSpeed/GTmetrix CSV report exports with spreadsheet formula-injection neutralization (`=`, `+`, `-`, `@`, tab, CR).
* Refreshed `languages/digitaluna-technical-seo-assistant.pot` to include all current translatable strings.

= 1.0.3 =
* Generalized the **Frontmatter & Draft Metadata Guard** to use universal English SEO/draft metadata keys (`meta_description`, `meta_title`, `seo_title`, `focus_keyphrase`, `canonical_url`, `draft_status`, `editorial_notes`, `photo_plan`, plus multi-key `title`/`slug`/`author`/`category`/`subcategory`/`tags`/`source`/`status` header clusters) alongside YAML frontmatter (`--- ... ---`).
* Added developer filter hooks `digitaluna_technical_seo_assistant_draft_metadata_keys` and `digitaluna_technical_seo_assistant_pagination_labels` so sites in any language can extend draft header keys or custom pagination labels without modifying core plugin files.

= 1.0.2 =
* Added **Auto Setting Max SEO** one-switch toggle inside Dashboard (*SEO & Core Web Vitals Readiness*) to apply a safe, high-impact SEO, XML Sitemap, Environment, Frontend CWV, and Media optimization preset with automatic snapshot backup and one-click restore.
* Added **Breadcrumbs Enable / Disable** toggle under **Search Appearance** controlling `BreadcrumbList` Schema.org `@graph` JSON-LD across posts, pages, CPTs, taxonomies, authors, and paginated archives, plus the optional `[dtseo_breadcrumbs]` shortcode.
* Added **Archive Pagination Hygiene (Page 2+)** controls under **Search Appearance**: omits duplicate `<meta name="description">`, `og:description`, `twitter:description`, and empty Schema descriptions on paginated archives while preserving `index, follow` and self-referencing canonical URLs, appends localized page numbers to paginated `<title>` (with `{page}` smart tag and duplicate suffix guard), and suppresses repeated page-1 archive/author descriptions via `get_the_archive_description`.
* Added **Frontmatter & Draft Metadata Guard** to strip accidentally pasted YAML frontmatter or draft key-value headers (such as `meta_description:`, `focus_keyphrase:`, `slug:`, `tags:`, or internal draft metadata blocks) from meta descriptions and archive card excerpts (`get_the_excerpt`).
* Updated Plugin Homepage (`Plugin URI`) to `https://www.digitaluna.co.id/plugin-digitaluna-technical-seo-assistant/` and author credit link to `https://www.digitaluna.co.id/`.

= 1.0.1 =
* Fixed duplicate and conflicting Open Graph / Twitter Card meta tags when Jetpack is active by automatically disabling Jetpack's Open Graph generator while Digitaluna social tags are enabled.
* Fixed social share image resolution (`og:image` / `twitter:image`) to fall back to the active WordPress Site Custom Logo when no featured image, default social image, or Knowledge Graph logo is set.
* Fixed automatic meta description extraction on page-builder pages (WPBakery, Divi, Fusion) where enclosing shortcodes previously resulted in empty descriptions, added static front page excerpt fallback when site tagline is empty, and omitted empty `description` fields from Schema.org `@graph` JSON-LD nodes.
* Fixed combined CSS `<link rel="preload">` mismatch when third-party CSS minifiers (WP Fastest Cache, Autoptimize, LiteSpeed Cache, WP Rocket) rewrite stylesheet URLs, preventing double CSS downloads and displaying an admin compatibility notice.
* Fixed `delay-loader.js` being loaded on pages with zero delayed scripts by automatically stripping the unused loader tag when no matching scripts are delayed.
* Fixed LCP hero image detection and lazy-load protection so above-the-fold slider/hero images tagged with `skip-lazy` or `no-lazy` are no longer skipped from LCP preloading or left with conflicting `loading="lazy"` attributes, and added GeneratePress/Smart Slider non-LCP UI image markers.
* Enhanced Clean Head Bloat to also remove Plugin Page Builder `<meta name="generator">` tags when present.
* Added optional `.htaccess` HTTP Security Headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, and `Permissions-Policy`) under Environment Optimization.

= 1.0.0 =
* Initial release of Digitaluna Technical SEO Assistant built for WordPress 6.9+ with native template enhancement output buffer support, WordPress Core XML Sitemap enhancements, native WordPress Settings API dashboard, zero page-cache conflicts, zero custom REST API routes, and universal PHP GD/Imagick media optimization.
* Includes Search Console verification and optional self-hosted Google OAuth 2.0 integration, Search Appearance templates, per-post SEO metabox with live SERP preview, Schema.org `@graph` JSON-LD with BreadcrumbList, Open Graph & Twitter Cards, and 5-plugin SEO Auto-Yield.
* Includes Frontend & Media optimization: pure-PHP HTML and CSS minification, inline small local CSS, CSS combining and preloading, JS defer and interaction-based third-party script delay, Google Fonts optimization, LCP hero image preload, automatic missing image width/height attributes, lightweight YouTube facades, image resizing/compression, and native WebP generation.
* Includes PageSpeed Insights v5 and GTmetrix REST API v2.0 performance testing: Letter Grade (A-F), Performance and Structure scores, CrUX real-user field data (including INP), page weight/request waterfall summary, 16-point optimization readiness checklist, historical inline SVG trend chart, scheduled monitoring, regression email alerts, weekly performance digest, CSV export, JSON portability, and WP-CLI commands.

== Upgrade Notice ==

= 1.0.4 =
Adds opt-in Dynamic robots.txt Rules (plus standalone Code Snippets / MU-plugin export) in the Search Console tab, updates the Author URI link, hardens JSON import and CSV export handling, and updates the translation template (.pot).

= 1.0.3 =
Generalizes the Frontmatter & Draft Metadata Guard to universal English metadata keys and adds developer filter hooks for custom draft metadata keys and pagination labels.

= 1.0.2 =
Adds Dashboard Auto Setting Max SEO one-click toggle (with backup & restore), Breadcrumbs Schema & shortcode toggle, Paginated Archive SEO hygiene (Page 2+ duplicate meta/description cleanup with self-canonical & index/follow intact), and Editorial Metadata Leak protection.

= 1.0.1 =
Recommended maintenance and compatibility release: fixes Jetpack Open Graph conflicts, custom logo OG image fallback, WPBakery/page-builder meta descriptions, third-party CSS minifier preload conflicts, unused delay-loader.js removal, LCP hero image detection for sliders, and adds optional .htaccess HTTP Security Headers.

== Resources ==

* Plugin logo (`admin/images/logo.png`, `admin/images/menu-icon.png`): Original custom artwork created for Digitaluna Technical SEO Assistant by the plugin author.
