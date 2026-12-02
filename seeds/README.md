# Renick Dusk — Theme Seeds

October-native seeding (October ≥ 4.3). One command installs everything the
demo needs — the site, blueprints, media, blog, jobs, menu and the editable
pages:

```bash
php artisan theme:seed <theme-folder>
```

`theme:seed` takes the theme's **directory name under `themes/`**, not its
`Renick.Dusk` code — `renick-dusk` on a Marketplace or Composer install, `dusk` in this
repo or a manual copy. `php artisan theme:list` prints the real name; the
wrong one fails with *"The theme … does not exist."*

Also available from the backend: *Settings → Site Theme → Manage → Seed
Content*. Seeding is idempotent — `update_existing: true` makes re-runs update
in place instead of duplicating, which also means a re-run resets seeded records
to the shipped content: an edited title or block on a seeded record is
overwritten. Re-seed only a demo you have not customised.

## Layout

| Path | Purpose |
|---|---|
| `blueprints/*.yaml` | Tailor blueprints (`Dusk\BlogTag`, `Dusk\BlogCategory`, `Dusk\BlogPost`, `Dusk\Page`, `Dusk\JobsPosition`, `Dusk\Menu`, `Dusk\Theme`). Copied **verbatim** to `app/blueprints/<theme-folder>/` by `theme:seed`, then migrated. **This is the single source of truth** — edit here, then re-run `theme:seed`. Because the copy is verbatim, blueprints must never reference a `themes/<folder>/…` path (e.g. `iconSvg`): the folder name is install-dependent. |
| `blueprints-submission/*.yaml` | The `Dusk\AppointmentRequest` submission blueprint, copied by the *Submission blueprints* step only on October 4.4+ (older versions abort `theme:seed` on it). |
| `data.yaml` | The seed script: site first, then submission blueprints, media, tags → categories → posts, pages, jobs and the menu. |
| `data/sites.json` | The `dusk` site every later step targets, imported by `Renick\Content\Models\SiteDefinitionImport`. |
| `data/*.json` | Entry rows per section. Rows carry explicit `id`s so posts can reference their category and tags, and the menu its pages. |
| `media/dusk/` | Demo photos, logos and the field guide PDF, imported into the media library (`dusk/…`) via `Media\Models\MediaLibraryItemImport`. Original to this theme (AI-generated photos, fictional logos), MIT-licensed, no real people or brands: see `THIRD-PARTY-NOTICES.md`. |

## Single site, English only

Dusk ships one site (`dusk`) and no translations. Stock
`Tailor\Models\RecordImport` imports into the *current* site context only, so
the entry steps use the plugin's `Renick\Content\Models\SiteAwareRecordImport`,
whose `site` attribute pins each step to `dusk` via `Site::withContext()`.
Those steps **skip** every row when the site is missing rather than mis-place
content, which is why `data.yaml` opens with the `SiteDefinitionImport` step.

The import is conservative on an install that is already set up:

- A site whose `code` already exists keeps its name, locale and routing (for
  example a `/dusk` prefix next to other sites); only its theme binding is
  refreshed. Re-seeding never undoes your edits to the site.
- `dusk` wants to be the unprefixed primary, so on a stock install it
  **adopts** the existing root site (`primary`) instead of adding a second
  competing root.
- The theme binding is derived from the directory being seeded, not from the
  JSON, so it is correct for both `dusk` and `renick-dusk`, and on a locked
  Marketplace install it binds to the editable child theme.

The blueprints are intentionally **not** duplicated in a theme-level
`blueprints/` directory: Tailor would index active-theme `blueprints/*.yaml`
a second time next to the `app/blueprints/` copies and fail
`tailor:migrate` with duplicate-UUID errors.
