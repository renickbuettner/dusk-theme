# create-child-theme skill

Ships inside Renick Dusk so it distributes with the theme. Generates an
OctoberCMS child theme (`parent: <Dusk directory>`) with its own customizer
defaults (primary color, corners, typefaces, color mode), an optional palette
and an optional page set without the blog.

- `SKILL.md`: the skill (October 4.x child-theme mechanics and steps).
- `templates/theme.yaml.tpl`: child `theme.yaml` with `parent:` and Dusk's customizer form.
- `templates/child.css.tpl`: light and dark palette token overrides.
- `templates/head-extra.htm.tpl`: loads `child.css` after `dusk.css`.

The pointer at `.claude/skills/create-child-theme/SKILL.md` in the repo root
routes Dusk requests here.
