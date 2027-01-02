<p align="center">
  <img src="admin/images/logo.png" alt="Digitaluna Technical SEO Assistant Logo" width="128" height="128">
</p>

<h1 align="center">Digitaluna Technical SEO Assistant</h1>

<p align="center">
  Maximize both <strong>On-Page SEO</strong> and <strong>Off-Page SEO</strong> performance with technical SEO, WordPress Core XML sitemap controls, Core Web Vitals optimization, universal PHP WebP image conversion, and Google PageSpeed Insights &amp; GTmetrix performance testing in one lightweight plugin.
</p>

<p align="center">
  By <a href="https://www.digitaluna.co.id/"><strong>Komara</strong></a> &amp; <strong>Cahyono Adi Putra</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Version-1.0.4-0052CC?style=flat-square" alt="Version 1.0.4">
  <img src="https://img.shields.io/badge/WordPress-6.9%2B-0052CC?style=flat-square&logo=wordpress&logoColor=white" alt="WordPress 6.9+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-4F5B93?style=flat-square&logo=php&logoColor=white" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/Core%20Web%20Vitals-Ready-0EA66C?style=flat-square" alt="Core Web Vitals Ready">
  <img src="https://img.shields.io/badge/License-GPLv2%2B-0EA66C?style=flat-square" alt="GPLv2 or later">
  <img src="https://img.shields.io/badge/Caching%20Conflicts-Zero-0B1A4A?style=flat-square" alt="Zero Caching Conflicts">
</p>

> **Disclaimer:** Digitaluna Technical SEO Assistant is an independent open-source WordPress plugin and is not affiliated with or endorsed by Google, Facebook or GTmetrix.

---

## Built for On-Page & Off-Page SEO

- **On-Page SEO & Technical Foundation:** Fine-tune page titles, meta descriptions, live Google search snippet previews, canonical URLs, `noindex`/`nofollow` directives, Schema.org `@graph` JSON-LD structured data, WordPress Core XML Sitemaps, and Core Web Vitals signals (LCP, CLS, INP) through HTML/CSS minification, script defer/delay, and native WebP optimization.
- **Off-Page SEO & External Visibility Readiness:** Strengthen external search visibility, social share CTR, and backlink equity with rich Open Graph & Twitter/X Cards, verified `Organization`/`Person` Knowledge Graph brand markup, clean canonical consolidation, multi-engine webmaster verification (Google, Bing, Yandex, Pinterest, Baidu), one-click XML sitemap submission, and 28-day Google Search Console analytics.

---

## Architecture Highlights

- **Built for Modern WordPress (6.9+):** Uses WordPress 6.9's native `wp_template_enhancement_output_buffer` filter (zero custom `ob_start()` buffers), WordPress Core XML Sitemaps (`wp_sitemaps_*` filters), `WP_HTML_Tag_Processor`, and native script/style enqueuing everywhere.
- **Zero Page Caching Conflicts:** Runs cleanly alongside NGINX FastCGI Cache, LiteSpeed Cache, Cloudflare APO, Varnish, or any caching plugin without touching `advanced-cache.php` or `object-cache.php`.
- **Zero Custom REST API:** Uses native WordPress Settings API (`options.php`), `admin-post.php`, and nonce-verified `admin-ajax.php` with zero extra REST endpoints.
- **Zero Frontend Stamps & Zero Telemetry:** Emits clean standard HTML resource hints, SEO metadata, and XML sitemaps, with no vendor attributes, no HTML comment stamps, no promotional banners, and no telemetry.
- **Scoped Admin Interface:** Pure HTML, Vanilla CSS (strictly scoped to `.dtseo-wrap` and `.dtseo-metabox`), and Vanilla JS loaded only on plugin screens (zero React/SPA bundles, zero Chart.js overhead, pure inline SVG charts).
- **Universal Hosting Compatibility:** Pure-PHP HTML and CSS minification (generated CSS stored strictly in `wp-content/uploads/digitaluna-technical-seo-assistant/`) plus native PHP `GD` / `Imagick` image compression and WebP conversion, with no external CLI binaries required.
- **5-Plugin SEO Auto-Yield:** Automatically pauses duplicate SEO meta, Schema output, and XML sitemap customization if Yoast SEO, Rank Math, All in One SEO, SEOPress, or The SEO Framework is active.

---

## Complete Feature List

### 1. Google Search Console & Webmaster Verification
- Instant HTML `<meta>` site verification for **Google Search Console**, **Bing Webmaster Tools**, **Yandex Webmaster**, **Pinterest**, and **Baidu** (paste either the full `<meta>` tag or just the verification token).
- Direct self-hosted **Google OAuth 2.0** connection using your own Google Cloud Client ID and Client Secret (zero third-party proxy servers).
- **1-Click XML Sitemap Submission** directly to your Google Search Console property (`PUT /webmasters/v3/sites/{siteUrl}/sitemaps/{feedpath}`).
- On-demand **28-Day Search Performance Report** showing Total Clicks, Impressions, Average CTR, Average Position, and **Top 10 Queries** table cached locally.
- Optional **Dynamic `robots.txt` Rules** via the WordPress `robots_txt` filter with automatic `home_url()` domain/protocol detection for `wp-sitemap.xml` and `news-sitemap.xml`, `blog_public` visibility compliance, physical `robots.txt` conflict detection, live output preview, and a copyable standalone PHP snippet (Code Snippets / MU-plugin).

### 2. Search Appearance & Technical SEO
- Configurable **Title Separator** (`-`, `|`, `•`, `»`, `/`, and more) and dynamic Smart-Tag templates (`{site_title}`, `{tagline}`, `{separator}`, `{title}`, `{excerpt}`, `{category}`, `{author}`, `{year}`, `{archive_title}`, `{archive_description}`).
- Real-time **Homepage Google Search Preview** in the admin tab plus a per-post/per-page **Search Appearance Metabox** with live SERP snippet preview, character counters, custom canonical URL, `noindex`, and `nofollow`.
- Connected **Schema.org `@graph` JSON-LD** structured data (`Organization` / `Person` Knowledge Graph, `WebSite` with `SearchAction`, `WebPage`, `BlogPosting`, and `BreadcrumbList`).
- **Open Graph** (`og:title`, `og:description`, `og:url`, `og:type`, `og:image`, article timestamps) and **Twitter / X Summary Cards** (`summary_large_image`) with fallback social share image support.
- Granular **Robots Indexing Controls** (`noindex` for Search & 404, Author archives, Date archives, Category archives, Tag archives, Posts, and Pages).
- Built-in **Auto-Yield** to prevent duplicate meta tags when a dedicated SEO plugin is active.

### 3. WordPress Core XML Sitemap Enhancements
- Opt-in customization of WordPress Core XML Sitemaps (`wp-sitemap.xml`) via native `wp_sitemaps_*` filters — works seamlessly with both pretty and plain permalinks.
- Selective **Post Types** and **Taxonomies** inclusion, optional **Author Archive Sitemap**, configurable max URLs per sitemap (100–5,000), and post ID exclusion list.
- Automatic exclusion of `noindex` posts and pages from XML sitemaps.
- Clean custom browser styling applied natively through `wp_sitemaps_stylesheet_css`.
- Automatic **Auto-Yield** when Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework is active.

### 4. Environment & Server Optimization
- Apache/LiteSpeed `.htaccess` **GZIP Compression (`mod_deflate`)** with `Vary: Accept-Encoding` header.
- **Efficient Static Cache Policy (`mod_expires`)** with `Cache-Control: public, max-age=31536000, immutable` and clean ETag hygiene (`FileETag None`).
- **Enable HTTP Keep-Alive** (`Connection: keep-alive`) to reuse TCP connections across requests.
- **Static Asset CDN Origin URL Rewriter** to serve uploads, theme, and plugin assets from your pull-zone CDN hostname.
- Optional **Enforce HTTPS (301 Redirect)** rule and runtime **Mixed-Content HTTPS Fixer** for same-origin assets.
- Per-area **WordPress Heartbeat API Control** (Post & Page Editor, Dashboard, Frontend Visitors: Disabled or 15s/30s/60s/90s/120s).
- **Database Maintenance** (scheduled weekly via WP-Cron or on-demand via AJAX) with live overhead counters for Post Revisions, Auto-Drafts, Trashed Posts, Spam Comments, Trashed Comments, Expired Transients, and Table Optimization.

### 5. Frontend Optimization
- Pure-PHP **HTML Minification** (preserves `<pre>`, `<code>`, `<textarea>`, `<script>`, `<style>`, and conditional comments) with URL exclusion patterns.
- Pure-PHP **CSS Minification** (preserves `calc()` spacing, quoted strings, and rebases relative `url()` paths), **Inline Small Local CSS (<= 4 KB)** via `wp_add_inline_style()`, optional **CSS Combining**, and `<link rel="preload" as="style">`.
- **Defer Render-Blocking JavaScript** and **Delay Non-Critical Third-Party JS Until User Interaction** (`pointerdown`, `keydown`, `touchstart`, `scroll`, `mousemove` with passive listeners and zero `unload` handlers for bfcache compliance) to reduce Total Blocking Time (TBT) and main-thread work.
- **Google Fonts Optimizer** (merges multiple enqueued Google Fonts CSS2 requests, enforces `font-display=swap`, and registers `preconnect` hints via WordPress core resource hints).
- **Preconnect to Required Origins**, **Local Font Preloading** (`.woff2` / `.woff`), and clean **DNS Prefetch** hints.
- **Remove Query Strings (`?ver=`)** and **WordPress Bloat Cleanup** (Disable Emojis, Disable oEmbed `wp-embed`, Remove frontend Dashicons CSS for logged-out visitors, Clean RSD/WLW/Shortlink/WP Generator `<head>` tags).

### 6. Universal Media Optimization
- **Browser-Native Lazy Loading** (`loading="lazy"`, `decoding="async"`) for content images, featured thumbnails, Gravatars, widgets, WooCommerce product images, iframes, and HTML5 `<video preload="none">`.
- **Above-the-Fold LCP Hero Protection:** Skips lazy-loading for the first 1–3 images with `fetchpriority="high" loading="eager" decoding="sync"`.
- **Preload Largest Contentful Paint (LCP) Image:** Automatically injects `<link rel="preload" as="image" fetchpriority="high">` in `<head>` (automatically preferring `.webp` when available).
- **Add Missing Explicit `width` and `height` on `<img>` Elements:** Resolves local image pixel dimensions automatically to prevent Cumulative Layout Shift (**CLS**).
- **Lightweight YouTube Facades:** Replaces heavy YouTube `<iframe>` players with clickable preview thumbnails and loads privacy-enhanced embeds (`youtube-nocookie.com`) only on click.
- **Maximum Uploaded Image Width** control (`2560px`, `2048px`, `1920px`, `1600px`, or disabled).
- **Universal PHP GD / Imagick Compression** (Low 85%, Medium 75%, High 60%) on new uploads and via chunked batch processor for existing Media Library images.
- **Native WebP Conversion & Delivery:** Generates smaller sidecar `.webp` files via PHP GD or Imagick and delivers them via `<picture>` tag rewriting (NGINX, Apache, LiteSpeed, CDNs) or `.htaccess` `Accept: image/webp` rules.

### 7. PageSpeed Insights & GTmetrix Performance Suite
- **Dual Testing Engines:**
  - **Google PageSpeed Insights v5** (Free Lighthouse + Real User Chrome UX Report / CrUX Field Data including real-user **INP**, **LCP**, **CLS**, **FCP**, **TTFB**).
  - **Official GTmetrix REST API v2.0** (Optional API key) supporting **Global Test Server Locations** (Vancouver, London, Sydney, San Antonio, Mumbai, Hong Kong, Sao Paulo), **Connection Speed Throttling** (Unthrottled, Cable, LTE, 4G, 3G), and **Ad Blocking**.
- **Performance Letter Grade (`A`–`F`)**, **Performance Score**, and **Structure Score** alongside all 6 Core Web Vitals & Lab Metrics (`LCP`, `FCP`, `CLS`, `TBT`, `Speed Index`, `TTFB`).
- **Page Weight & Request Waterfall Summary** (Total Page Size, Total HTTP Requests, DOM Elements, and per-resource-type breakdown table) + **Top Optimization Opportunities** ranked by impact.
- **Live 16-Point Performance Recommendations Audit Matrix** showing real-time Optimized/Recommended status across Lighthouse, PageSpeed, and GTmetrix audits with 1-click jump links.
- **Page Overview (Typical Median / Best / Worst)** + **Pure-SVG Historical Performance & Structure Trend Chart** (zero JS chart library overhead).
- **Scheduled Performance Monitoring (`WP-Cron`):** Daily, Weekly, or Monthly automated tests on up to 5 monitored URLs.
- **Custom Regression Email Alerts & Alert Log:** Automatically emails you when Performance Score drops below your threshold or LCP exceeds your ms limit (with 6-hour per-URL repeat suppression).
- **Weekly Performance Digest Email** and **1-Click CSV Report Export** for spreadsheets or client dashboards.

### 8. Tools, WP-CLI & Clean Uninstall
- Portable **JSON Settings Export / Import** (auto-strips API keys and OAuth secrets by default) and **1-Click Reset to Defaults**.
- Native **WP-CLI Commands** (`wp digitaluna-technical-seo-assistant status`, `clear-assets`, `db-cleanup`, `export`, `import`).
- Complete **Uninstall Cleanup** (`uninstall.php`) removing `.htaccess` markers, generated CSS assets, cron jobs, plugin options, alert logs, and post meta when deleted.

---

## Performance Recommendations Coverage Matrix

| Performance Audit Category | Covered Recommendations | Digitaluna Technical SEO Assistant Module |
| :--- | :--- | :--- |
| **Core Web Vitals (LCP)** | Preload LCP image, Do not lazy-load LCP image, Reduce initial server response time | Media + Environment |
| **Core Web Vitals (CLS)** | Explicit `width` & `height` on `<img>` elements, Font `display=swap` | Media + Frontend |
| **Core Web Vitals (TBT / INP)** | Delay non-critical third-party JS, Defer render-blocking JS, YouTube facades, Passive listeners | Frontend + Media |
| **Images & Media** | Serve images in next-gen WebP, Defer offscreen images, Efficiently encode & properly size images | Media |
| **Network & Server** | Enable text compression (GZIP + Vary), Efficient static cache policy (Expires + Immutable + ETag), Enable Keep-Alive, Preconnect to required origins, Use a CDN | Environment + Frontend |
| **Payload & Bloat** | Minify HTML & CSS, Inline small CSS, Keep request counts low (disable emojis, oEmbed, frontend Dashicons, head bloat), bfcache compliance | Frontend |
| **Monitoring & Reporting** | Grade (A-F), Performance + Structure Scores, CrUX real-user INP, Waterfall summary, Global Locations, Throttling, Ad Blocking, Scheduled Monitoring, Historical Graphs, Regression Alerts, Weekly Digest, CSV Export | PageSpeed & GTmetrix |

---

## Installation

![Digitaluna Technical SEO Assistant — WordPress Installation Walkthrough](docs/screenshots/12-installation-guide.png)

### Option A: WordPress.org Plugin Directory (Recommended)
1. Log in to your WordPress Admin dashboard and go to **Plugins > Add New Plugin**.
2. Search for **Digitaluna Technical SEO Assistant**.
3. Click **Install Now**, then click **Activate**.
4. Click **Settings** under the plugin name or open **SEO Assistant** in the WordPress admin sidebar.

### Option B: Upload Release ZIP
1. Download `digitaluna-technical-seo-assistant.zip` from [WordPress.org](https://wordpress.org/plugins/digitaluna-technical-seo-assistant/) or the [GitHub Releases](https://github.com/arramuse-lab/Ultimate-SEO-Assistant/releases) page.
2. In your WordPress Admin dashboard, go to **Plugins > Add New Plugin > Upload Plugin**.
3. Choose `digitaluna-technical-seo-assistant.zip`, click **Install Now**, and click **Activate Plugin**.

### Option C: WP-CLI
```bash
wp plugin install digitaluna-technical-seo-assistant --activate
```

### Option D: Manual FTP / SFTP or Git Clone
```bash
cd wp-content/plugins
git clone https://github.com/arramuse-lab/Ultimate-SEO-Assistant.git digitaluna-technical-seo-assistant
```
Then activate **Digitaluna Technical SEO Assistant** from **Plugins > Installed Plugins**.

### Post-Installation Setup Checklist
1. **Dashboard Overview:** Open **SEO Assistant** to verify PHP version, `GD`/`Imagick` WebP support, and `.htaccess` writability.
2. **Search Console:** Add your HTML verification tag (Google, Bing, Yandex, Pinterest, Baidu) or connect self-hosted Google OAuth 2.0 for 1-click XML sitemap submission and 28-day Search Performance metrics.
3. **Search Appearance:** Configure title/description templates, Schema.org `@graph` JSON-LD, and Open Graph / Twitter Cards (automatically yields to Yoast SEO, Rank Math, AIOSEO, SEOPress, or The SEO Framework when active).
4. **XML Sitemap, Environment, Frontend & Media:** Enable only the optimizations suited to your hosting stack.
5. **Purge Cache & Verify:** Clear any server, CDN, or page cache once after saving settings, then run a baseline test in the **PageSpeed & GTmetrix** tab.

---

## WP-CLI Commands

```bash
wp digitaluna-technical-seo-assistant status
wp digitaluna-technical-seo-assistant clear-assets
wp digitaluna-technical-seo-assistant db-cleanup
wp digitaluna-technical-seo-assistant export > digitaluna-technical-seo-assistant-settings.json
wp digitaluna-technical-seo-assistant import digitaluna-technical-seo-assistant-settings.json
```

---

## Requirements

- WordPress **6.9** or higher
- PHP **7.4** or higher (tested up to PHP 8.3 and WordPress 7.2)
- PHP `GD` or `Imagick` extension (optional, required only for image compression and WebP generation)

## License

Licensed under the **GNU General Public License v2.0 or later** (`GPL-2.0-or-later`). See [LICENSE](LICENSE) for full details.
