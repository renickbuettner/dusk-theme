---
name: create-child-theme
description: Generate an OctoberCMS child theme that inherits from Renick Dusk (the Tailwind theme) with its own primary color, palette, corners, typefaces, default color mode, page set and optional blog. Use when a user wants a new theme "based on Dusk", "a Dusk child theme", a re-skinned Dusk, or a client variant of Dusk. Scaffolds themes/<slug> with theme.yaml parent set to Dusk's real directory name, the customizer defaults and an optional child.css, then verifies it via a throwaway prefixed site.
---

# Create a Dusk child theme

A Dusk child inherits every layout, page, partial, block, blueprint and asset
from **Renick Dusk** and changes only its look. Most of Dusk's look is already
data: the theme customizer (primary color, corners, typefaces, default color
mode, brand name, logo) writes CSS custom properties at runtime. A child is
therefore usually just a `theme.yaml` with different customizer defaults, plus
an optional `child.css` for the sand/moss palette.

Ship-with-the-theme note: this skill lives in `themes/dusk/skills/create-child-theme/`
so it travels with the theme. The repo's `.claude/skills/create-child-theme/`
pointer routes Dawn requests to Dawn's skill and Dusk requests here.

## How OctoberCMS child themes work (verified on October 4.x)

- `theme.yaml` declares `parent:` with the parent's **directory name**, not its
  `code:`. Dusk's directory is `dusk` in this repo or a manual copy,
  `renick-dusk` on a Marketplace or Composer install. Resolve it with `php artisan theme:list` before
  writing `parent:`. Below, `<dusk>` means that resolved name.
- **On a Marketplace or Composer install Dusk is locked.** `theme:check` writes a
  `.themelock` into `themes/renick-dusk` and creates `themes/renick-dusk-child`,
  which already runs the sites (`theme:seed` binds them to it); a site pointed at
  the locked parent fails with "The theme renick-dusk is locked". So `theme:list`
  shows two candidates: `renick-dusk` is the parent, `renick-dusk-child` is the
  customer's theme. To re-skin that install, customise the existing child
  (`theme.yaml` form defaults, `partials/site/head-extra.htm`, `assets/css/child.css`);
  for an additional variant write `parent: renick-dusk` (never the `-child`, never
  the code). Never bind a site to the locked parent.
- Files resolve child first, then parent: any `pages/`, `layouts/`, `partials/`
  or `content-blocks/` file in the child wins, everything else comes from Dusk.
  Assets fall back per file (`assets/<path>` missing in the child → Dusk's).
- **Customizer fields are not inherited.** The child's `theme.yaml` must carry
  the whole `form:` block (the template has it). Its `default:` values apply
  without anyone saving the form: `ThemeData::afterFetch()` merges field
  defaults under the stored data. So the child's defaults ARE its design.
  Dusk's templates read the ACTIVE theme's data (`this.theme.*`, `dusk_look()`),
  which on the child's site is the child's.
- **Blueprints are shared install-wide.** Dusk runs on Tailor blueprints
  `Dusk\Page`, `Dusk\BlogPost`, `Dusk\BlogCategory`, `Dusk\BlogTag`,
  `Dusk\JobsPosition`, the `Dusk\Theme` and `Dusk\Menu` globals and the
  `Dusk\AppointmentRequest` submission blueprint. Never copy them into the child:
  duplicate handles/UUIDs break `tailor:migrate`.
- **Content pages are data, not files.** `pages/` only holds route shells
  (`index`, `page` catch-all on `fullslug`, `blog`, `blog-post`, `job`, `404`).
  A new site bound to the child 404s on `/about` until it has `Dusk\Page`
  entries. Backfill with `tailor:propagate --site=<dusk site id> --blueprint=<handle>`
  per content blueprint (never without `--blueprint`: that also copies
  appointment submissions, i.e. visitors' personal data, to every site).
- **Activation is per site** through the site's `theme` column. On this
  multisite dev install never retarget the primary (`content-test`) site.

## What Dusk exposes to a child

- **Customizer** (`theme.yaml` `form:`): `brand_name`, `brand_logo`,
  `primary_color` (a full 50–900 scale is derived from it with `color-mix`),
  `corner_style` (`sharp|soft|round`), `font_pair` (`jakarta|fraunces|instrument`,
  self-hosted), `color_mode` (`system|light|dark`, visitors can still toggle),
  `view_transitions`.
- **Palette tokens** in `assets/src/tokens.css` (compiled into `assets/dist/dusk.css`):
  `--dusk-bg`, `--dusk-surface`, `--dusk-sunken`, `--dusk-soft`, `--dusk-ink`,
  `--dusk-muted`, `--dusk-line`, `--dusk-accent`, `--dusk-accent-soft`, plus the
  dark set under `[data-mode="dark"]` and `@media (prefers-color-scheme: dark) :root:not([data-mode])`.
  Every template uses these through Tailwind utilities (`bg-surface`, `text-ink`,
  `border-line`, `bg-primary`…), so redefining the variables re-skins the whole
  site, both modes, without touching markup. There are no hardcoded hex colors
  in Dusk's templates except the fixed light/dark values inside `.rc-bg-dark`,
  `.rc-bg-primary` and `.rc-tone-inverted` sections (`assets/src/blocks.css`).
- **Primary contrast**: `partials/site/look.php` prints `--dusk-ui-l/-d` (link/chip
  color), `--dusk-fill-l`, `--dusk-on-l/-d` (button text) and `--dusk-brand-ink/-on/-muted/-tile`
  (`.rc-bg-primary`; `-tile` is the opaque card fill there, `-muted` is checked against it) next to `--dusk-primary`, derived by `partials/site/contrast.php`
  so any primary color stays WCAG AA in both modes (`DuskContrastTest` in the Renick.Content repo's plugin tests; on an installed theme it is not shipped, so check the contrast in the browser: the computed link/chip and button-text colors against their backgrounds must reach 4.5:1 in light and dark). Use
  `bg-primary-fill` (not `bg-primary`) for a filled surface that carries `text-on-primary`.
- **Accent text**: `--dusk-accent` is a fixed decorative color (fills, lines, icons, quote marks).
  Accent-colored *text* uses `--dusk-accent-ink` (tokens.css), which keeps 4.5:1 on every surface
  in both modes; a child that changes `--dusk-accent` must re-pick it (`DuskContrastTest` in the monorepo, otherwise the browser check above).
- **`partials/site/head-extra.htm`**: empty in Dusk, rendered right after
  `dusk.css`. A child overrides it to load `assets/css/child.css`; no layout
  copy is needed.
- **Structure partials** a child may override as whole files:
  `partials/site/header.htm`, `footer.htm`, `mark.htm` (the leaf logo mark),
  `page-render.htm`; the route shells in `pages/`; block partials in
  `partials/renick-content/` and theme blocks in `content-blocks/`.
- **New Tailwind classes need a build.** `dusk.css` only contains the utilities
  Dusk's own templates use. A child that writes markup with utilities Dusk never
  uses must either stick to existing classes, put plain CSS in `child.css`, or
  build its own stylesheet with the Tailwind CLI (`npm i -D tailwindcss@4.3.5
  @tailwindcss/cli@4.3.5`, then `npx @tailwindcss/cli` on a copy of
  `assets/src/app.css` with `@source` for the child's folders).
- **Two sheets.** `assets/dist/dusk.css` loads everywhere; `assets/dist/dusk-shop.css`
  (OFFLINE.Mall rules) loads only when `dusk_needs_shop_css` in
  `partials/site/boot.php` sets `duskShopCss` for `partials/site/head.htm`. A child that
  overrides `head.htm` or `boot.php` must keep both, or the shop renders unstyled.
- **Plugin CSS is baked into `dusk.css`.** `renick-content.css` is compiled in, so
  after a Renick.Content update rebuild Dusk. The installed theme has no `package.json`: in
  `themes/<dusk>` run `npm i -D tailwindcss@4.3.5 @tailwindcss/cli@4.3.5`, then
  `npx @tailwindcss/cli -i assets/src/app.css -o assets/dist/dusk.css --minify` and the same
  with `shop.css` / `dusk-shop.css` (`--watch` while editing). `pnpm build` / `pnpm watch` work
  only in the monorepo. A child's own stylesheet needs the same rebuild.

## Under the editing bar (frontend editing)

Editors get a fixed 44px bar on every page that pushes the document down and sets
`--rc-admin-bar-height` on `:root` (`0px` collapsed, unset for visitors). Dusk maps it to the token
`--dusk-bar` (falls back to `0px`).

- Anything positioned against the viewport top uses it: `top-(--dusk-bar)` on a sticky or fixed
  element, `calc(... + var(--dusk-bar))` in CSS (`[id]` scroll margin, skip link, `body` min-height,
  Mall's `--mall-nav-h`, the filter drawer). The header, its mobile menu and backdrop already do.
- After a block swap the client dispatches `document` event `rc:content-replaced` with
  `detail.roots` (Element[]). `dusk.js` re-runs the reveal observer and the hero video setup for
  those roots (`.dusk-reveal:not(.is-in)`, `[data-dusk-hero-video]:not([data-dusk-bound])`); a child's
  own block scripts must do the same, idempotently. The event never fires for visitors.

## Step 1: Ask the user

One AskUserQuestion call, only for what the prompt does not already say:

1. **Name and slug.** Slug in kebab-case, lowercase (e.g. `acme-ember`). It is
   the directory name and the value sites point their `theme` at.
2. **Primary color.** A hex value or a mood you translate into one. Check
   text contrast of white on it (WCAG AA, 4.5:1); Dusk derives the dark-mode
   variant itself.
3. **Palette.** Keep Dusk's sand & moss neutrals, or a new set of neutrals
   (bg, surface, sunken, ink, muted, line, accent) for light and dark. Only a
   new palette needs `child.css`.
4. **Corners:** sharp, soft or round. **Typefaces:** Plus Jakarta Sans,
   Fraunces + Figtree, or Instrument Sans. **Default color mode:** system,
   light or dark.
5. **Pages and blog.** Which pages the child's site keeps (they are data, see
   above), and whether the blog stays. Blog off: override
   `partials/site/header.htm` and `footer.htm` without the Blog links and ship
   `pages/blog.htm` and `pages/blog-post.htm` whose `onStart()` returns
   `$this->controller->run('404');`.

## Step 2: Scaffold `themes/<slug>/`

1. `theme.yaml` from `templates/theme.yaml.tpl`: fill `{{NAME}}`,
   `{{DESCRIPTION}}`, `{{AUTHOR}}`, `{{HOMEPAGE}}`, `{{SLUG}}`, `{{DUSK_DIR}}`,
   `{{PRIMARY}}`, `{{CORNERS}}`, `{{FONT}}`, `{{MODE}}`. Name, description,
   author, homepage and primary sit inside single quotes: write a `'` in the
   value as `''` (`O''Brien Studio`), or the YAML breaks.
2. `version.yaml`: `1.0.0: First version of <Name>.`
3. Only with a new palette: `assets/css/child.css` from
   `templates/child.css.tpl` (every placeholder filled, light AND dark): `{{BG}}`,
   `{{SURFACE}}`, `{{SUNKEN}}`, `{{SOFT}}`, `{{INK}}`, `{{MUTED}}`, `{{LINE}}`,
   `{{ACCENT}}`, `{{ACCENT_SOFT}}`, `{{ACCENT_INK}}` (accent text, 4.5:1 on every surface) and the same ten with a `DARK_` prefix. Dusk's
   dark accent is lighter and its soft accent near-black, so a light accent left
   in dark mode glares; and
   `partials/site/head-extra.htm` from `templates/head-extra.htm.tpl`.
4. Only if the user wants them: header/footer/mark overrides, blog-off shells.

No `{{…}}` placeholder may remain. Never hardcode `themes/dusk/` in a child file;
Dusk's layouts resolve their own folder through the parent chain.

On this dev install `src/app*/themes/` holds one symlink per theme. Link the
child into the install you test on, or it stays invisible:
`ln -s <repo>/themes/<slug> src/app-<name>/themes/<slug>` (relative links like
the existing ones), then `php artisan theme:clear`.

## Step 3: Verify on a throwaway prefixed site

1. `php artisan theme:list` lists the child with `parent=<dusk>`.
2. Create a disposable site (assign `code` directly; it is guarded):
   ```
   php artisan tinker --execute '
   $s = \System\Models\SiteDefinition::where("code", "child_preview")->first() ?: new \System\Models\SiteDefinition;
   $s->code = "child_preview"; $s->name = "Child preview"; $s->theme = "<slug>"; $s->locale = "en";
   $s->is_primary = false; $s->is_enabled = true; $s->is_enabled_edit = true;
   $s->is_prefixed = true; $s->route_prefix = "/preview"; $s->sort_order = 99;
   $s->save(); \Site::resetCache(); echo $s->id;'
   ```
3. Snapshot the entry ids per blueprint. `tailor:propagate` fills EVERY site
   that lacks a record, not only the new one, so the ids it creates are
   recorded right after it runs and cleanup deletes only those:
   ```
   php artisan tinker --execute '
   $snap = [];
   foreach (["Dusk\\Page", "Dusk\\BlogPost", "Dusk\\BlogCategory", "Dusk\\BlogTag", "Dusk\\JobsPosition"] as $b) {
     $snap[$b] = \Tailor\Models\EntryRecord::inSection($b)->withoutGlobalScopes()->get(["id", "site_id"])
       ->groupBy("site_id")->map(fn ($rows) => $rows->pluck("id")->all())->all();
   }
   file_put_contents(storage_path("temp/child-preview-snapshot.json"), json_encode($snap));
   echo json_encode(array_map(fn ($bySite) => array_map("count", $bySite), $snap));'
   ```
   Then backfill content from the Dusk site, one blueprint at a time:
   ```
   for b in 'Dusk\Page' 'Dusk\BlogPost' 'Dusk\BlogCategory' 'Dusk\BlogTag' 'Dusk\JobsPosition'; do
     php artisan tailor:propagate --site=<dusk site id> --blueprint="$b"
   done
   ```
   Immediately afterwards, replace the snapshot with the ids propagation created:
   ```
   php artisan tinker --execute '
   $file = storage_path("temp/child-preview-snapshot.json");
   $snap = json_decode((string) file_get_contents($file), true);
   $created = [];
   foreach ($snap as $b => $bySite) {
     $before = array_merge([], ...array_values($bySite));
     $created[$b] = \Tailor\Models\EntryRecord::inSection($b)->withoutGlobalScopes()->whereNotIn("id", $before)->pluck("id")->all();
   }
   file_put_contents($file, json_encode(["created" => $created]));
   echo json_encode(array_map("count", $created));'
   ```
   The `Dusk\Menu` and `Dusk\Theme` globals are per site and not propagated:
   without a menu record the preview site shows the automatic page-tree nav.
4. Load `/preview/`, `/preview/about` and `/preview/blog` headless in light and
   dark mode. Check that the computed `--dusk-primary` equals the chosen
   color, that corners match (`--dusk-r-card`), that the font pair is applied
   (`<html data-font>`), and, with a palette, that `child.css` loads after
   `dusk.css` and `--dusk-bg` changed in both modes. `/preview/blog` rendering
   proves file fallback to Dusk.

## Step 4: Clean up

Delete the entries step 3 recorded as created, without global scopes
and without events (the blueprints are `multisite: all`, so a normal delete
cascades to the Dusk site's records); submissions only on the preview site.
Then delete the site, the symlink and, for a demo, the theme. Without the
recorded ids nothing is deleted:
```
php artisan tinker --execute '
$file = storage_path("temp/child-preview-snapshot.json");
$snap = json_decode((string) @file_get_contents($file), true);
$s = \System\Models\SiteDefinition::where("code", "child_preview")->first();
if (!is_array($snap["created"] ?? null) || !$s) {
  echo "No recorded ids or no preview site: nothing deleted.";
} else {
  foreach ($snap["created"] as $b => $ids) {
    \Tailor\Models\EntryRecord::withoutEvents(fn () => \Tailor\Models\EntryRecord::inSection($b)
      ->withoutGlobalScopes()->whereIn("id", $ids)->get()->each->forceDelete());
  }
  \Tailor\Models\EntryRecord::withoutEvents(fn () => \Tailor\Models\EntryRecord::inSection("Dusk\\AppointmentRequest")
    ->withoutGlobalScopes()->where("site_id", $s->id)->get()->each->forceDelete());
  $s->delete();
  unlink($file);
}
\Site::resetCache();'
```
Leave activation of a real deliverable to the user and never commit; the
caller decides.

## Guardrails

- `parent:` is Dusk's directory name, resolved, never `Renick.Dusk`.
- Copy the full customizer `form:`; it is not inherited.
- Never duplicate Dusk's blueprints. Never retarget the primary site.
- Propagate per blueprint; never propagate submissions.
- Keep fonts self-hosted; no external CSS or font links.
- `child.css` overrides tokens, not Tailwind utilities; define light and dark.
