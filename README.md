# Dusk

**Dusk** (package `Renick.Dusk`) is a calm showcase theme for the [Renick.Content](https://www.renick.io/en/content-plugin) block editor on October CMS. It is the Tailwind CSS sibling of the Bootstrap theme Dawn: sand and linen surfaces, a sage primary, large soft corners, a light and a dark mode, and every block of the editor restyled for it. The frontend is branded simply **Dusk**.

> **License:** Dusk (this theme) is MIT licensed, see [LICENSE](LICENSE). The bundled fonts are SIL OFL 1.1, see [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md). The Renick.Content **plugin** is licensed separately and is **not** covered by this MIT license.

## What it demonstrates

- **Every editor block in Tailwind.** Plugin blocks whose default markup relies on Bootstrap are overridden in [`partials/renick-content/`](partials/renick-content/); the rest render with the plugin's own markup. Bootstrap CSS is never loaded; the layout tells the editor preview the same through the `renick.content.resolvePreviewAssets` event.
- **Eleven theme blocks** in [`content-blocks/`](content-blocks/), offered in the editor's "Dusk" picker group: hero, hero-numbers, features, pricing-table, data-table, blog-slider, jobs-listing, bento-grid, logo-cloud, team and newsletter. Field names of the blocks Dusk shares with Dawn are identical, so their content moves between the themes.
- **Light and dark mode.** The default follows the visitor's system or is fixed in the customizer; a toggle in the header remembers the visitor's choice.
- **A customizer instead of a stylesheet.** Brand name, logo, primary color (a full shade scale is derived from it), corner style (sharp, soft, round), typefaces (Plus Jakarta Sans, Fraunces + Figtree, Instrument Sans, all self-hosted) and the default color mode are set in *Settings → Site Theme → Customize*.
- **Tailor-powered content.** Pages (`Dusk\Page`), a blog with tags, categories and pagination, job postings with JobPosting JSON-LD, a mega menu (`Dusk\Menu`) and an appointment request form (`Dusk\AppointmentRequest`, October 4.4+).
- **RainLab.Pages** 2.x and 3.x through the `static` layout, and an **OFFLINE.Mall** shop through the Renick.Content shop scaffold (`templates/mall/`).
- **SEO** on every page: title, description, canonical, Open Graph, Twitter Card and JSON-LD (`WebPage`, `AboutPage`, `ContactPage`, `LocalBusiness`, `Organization`, `BlogPosting`, `JobPosting`).
- **Turbo view transitions** between pages (October 4.3+), switchable in the customizer.

Dusk is English only. It does not require RainLab.Translate.


## Installation

Requirements: October CMS 4.x on PHP 8.2 or later and Renick.Content 1.1.5 or later; frontend editing needs Renick.Content 1.1.7 or later. Tailor is part of October core.

1. Install the theme from the Marketplace or with Composer (`composer require renick/dusk-theme`). Both install it as `themes/renick-dusk`; a copy of this repository's folder is `themes/dusk`.
2. Seed the demo content: `php artisan theme:seed <theme-folder>` (`php artisan theme:list` prints the folder name). See [seeds/README.md](seeds/README.md). An install whose only site is an unprefixed primary site is adopted: that site is renamed, switched to the demo's language and bound to the theme. The empty default site of a fresh install is adopted silently. "Empty" means the stock `primary` site with no theme of its own, no Tailor entries, no static pages, no saved theme customisation and no media files; other plugins' tables are not checked, and a site built inside October's stock `demo` theme cannot be told from a fresh install, so the question is a safety net, not a guarantee. For any other site the seed lists every attribute it would change and asks for confirmation, only in a real terminal (the backend's Seed action and runs without a terminal refuse), and stops without changing anything if you do not confirm; `RENICK_CONTENT_SEED_ADOPT=1` confirms an automated run. On an install with more than one site, or whose root or prefix is already in use, the demo sites get their own prefix (`/dusk`), are not made primary, and existing sites are left untouched. A free root stays the demo's. To move a prefixed demo site to the root later, open Settings → Sites, switch off the site's route prefix option (an empty prefix with the option still on makes every page except `/` redirect to itself) and make it primary; the previous root site then needs a prefix of its own or must be disabled. Without this, two sites would answer the same URL and the demo pages would return 404. Running the seed again resets the seeded demo records (pages, blog posts, tags, categories, jobs and the menu) to the shipped content: an edited title or block on a seeded record is overwritten. Brand and colour settings under *Settings → Site Theme* are not part of the seed. Re-seed only a demo you have not customised.
3. Activate the theme for your site, then open *Settings → Site Theme → Customize* to set brand, color and typefaces.

For the shop, enable the OFFLINE.Mall integration in the Renick.Content settings and run the shop scaffold for the active theme.

## Customizing

- **Colors, corners, fonts, mode:** the customizer. Nothing needs to be rebuilt.
- **A deeper re-skin:** create a child theme with the bundled skill in [`skills/create-child-theme/`](skills/create-child-theme/). A child overrides the palette tokens in a small `child.css` and inherits everything else.
  On a Marketplace or Composer install `theme:check` locks `renick-dusk` and creates `renick-dusk-child`, which runs your sites; customise that child, or give a new variant `parent: renick-dusk`. A site pointed at the locked parent fails with "The theme renick-dusk is locked".
- **Own markup with new Tailwind classes:** the shipped `assets/dist/dusk.css` only contains the classes Dusk's templates use. Rebuild it after changing templates:

  ```bash
  cd themes/<theme-folder>
  npm i -D tailwindcss@4.3.5 @tailwindcss/cli@4.3.5
  npx @tailwindcss/cli -i assets/src/app.css -o assets/dist/dusk.css --minify
  npx @tailwindcss/cli -i assets/src/shop.css -o assets/dist/dusk-shop.css --minify
  ```

  The installed theme ships no `package.json`, so the first line installs the Tailwind CLI. Add `--watch` to a build line to rebuild while you edit. `pnpm install && pnpm build` and `pnpm watch` exist only in the Renick.Content monorepo checkout.

- **After updating Renick.Content, rebuild.** The plugin's block stylesheet (`plugins/renick/content/assets/frontend/renick-content.css`) is compiled into `dusk.css`, so a plugin update that touches it leaves a stale block layer until you run the build above (in the monorepo: `pnpm build`). `DuskThemeTest::testBakedPluginCssMatchesThePluginSheet` and the `dusk-css` CI job fail on such drift.

  Sources live in `assets/src/`; `app.css` lists the folders Tailwind scans and imports the plugin sheet from the project root. The OFFLINE.Mall rules sit in `dusk-shop.css`, which `partials/site/boot.php` (`dusk_needs_shop_css`) flags and `partials/site/head.htm` loads only on the shop layout or a page with a Mall component. A child that overrides `head.htm` or `boot.php` must keep that link and flag. The fonts are already in `assets/fonts/`.

## Caching

With `cms.enable_asset_minify` on (production), CombineAssets minifies `dusk.js` and the plugin script; the shipped files stay unminified.

October sets no `Cache-Control` on theme fonts, resized images or media, so repeat visits revalidate. `/combine/*` already carries a long lifetime. Add this to your web server. `immutable` is only safe for URLs that change when the file does: resized images (hash in the name) and `/combine/*`. Fonts and `assets/dist` are served under fixed names, so they get `max-age=86400`:

```apache
<IfModule mod_headers.c>
    <LocationMatch "^/storage/app/resources/resize/">
        Header set Cache-Control "public, max-age=31536000, immutable"
    </LocationMatch>
    <LocationMatch "^/themes/[^/]+/assets/(fonts|dist)/">
        Header set Cache-Control "public, max-age=86400"
    </LocationMatch>
    <LocationMatch "^/storage/app/media/">
        Header set Cache-Control "public, max-age=86400"
    </LocationMatch>
</IfModule>
```

```nginx
location ^~ /storage/app/resources/resize/ {
    add_header Cache-Control "public, max-age=31536000, immutable";
}
location ~ ^/themes/[^/]+/assets/(fonts|dist)/ {
    add_header Cache-Control "public, max-age=86400";
}
location ^~ /storage/app/media/ {
    add_header Cache-Control "public, max-age=86400";
}
```

`assets/dist` is only requested through `/combine` (versioned by file time), so the `dist` match is a safety net; resized images are named by a hash of source and options, media files are not, hence the short lifetime.

## Structure

| Path | Purpose |
|---|---|
| `layouts/` | `default` (site chrome), `static` (RainLab.Pages) |
| `pages/` | Route shells: home, catch-all page, blog, blog post, job, 404 |
| `partials/site/` | Header, footer, head, color mode, SEO, cover-image and Tailor helpers |
| `partials/renick-content/` | Tailwind overrides of plugin blocks; `_`-prefixed files are helpers shared through `rc_partial` |
| `content-blocks/` | Dusk's own blocks |
| `templates/mall/` | Shop layout, pages and Mall partials for the shop scaffold |
| `assets/src/` | Tailwind sources and design tokens |
| `assets/dist/` | Compiled `dusk.css` (with the block CSS) and `dusk-shop.css`, committed |
| `seeds/` | Blueprints, demo content and media for `theme:seed` |
