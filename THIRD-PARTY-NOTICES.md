# Third-party notices

## Fonts

The variable WOFF2 files in `assets/fonts/` are taken unmodified from the
[Fontsource](https://fontsource.org) packages and are licensed under the
[SIL Open Font License 1.1](https://openfontlicense.org).

| Family | Copyright |
|---|---|
| Plus Jakarta Sans | Copyright 2020 The Plus Jakarta Sans Project Authors |
| Fraunces | Copyright 2020 The Fraunces Project Authors |
| Figtree | Copyright 2022 The Figtree Project Authors |
| Instrument Sans | Copyright 2022 The Instrument Sans Project Authors |

Each family's licence text and copyright notice, copied unchanged from its Fontsource package, ships next to the fonts as `assets/fonts/LICENSE-<family>.txt`: `LICENSE-plus-jakarta-sans.txt`, `LICENSE-fraunces.txt`, `LICENSE-figtree.txt`, `LICENSE-instrument-sans.txt`. `pnpm fonts`, run in the Renick.Content monorepo, copies them together with the font files.

## Build tooling

The compiled stylesheet `assets/dist/dusk.css` is generated with
[Tailwind CSS](https://tailwindcss.com) 4.3.5 (version from `pnpm-lock.yaml`) and contains its preflight reset.
Tailwind CSS is Copyright (c) Tailwind Labs, Inc. and released under the MIT licence:

```text
MIT License

Copyright (c) Tailwind Labs, Inc.

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.
```

The `pnpm` commands named in this file (`pnpm fonts`, the build) run in the Renick.Content monorepo; `package.json`, `pnpm-lock.yaml` and `scripts/` are not part of a standalone copy of this theme.

## Demo media

The demo media is original to this theme, released under the theme's
[MIT licence](LICENSE), and shows no real people, brands or products.

| Files | Origin |
|---|---|
| `seeds/media/dusk/*.jpg` (photos, portraits), `assets/images/social.jpg` | Images generated with an AI image model by the theme author. The portraits are synthetic. |
| `seeds/media/dusk/portrait-ines.jpg`, `avatar-*.jpg` | Flat avatar illustrations drawn for this theme (neutral placeholders, no real people). |
| `seeds/media/dusk/logos/*.svg` | Logos of fictional companies, drawn for this theme. |
| `seeds/media/dusk/hero-loop.mp4` | Looping hero video created for this theme. |
| `seeds/media/dusk/field-guide.pdf` | Sample PDF authored for the demo. |
| `assets/images/theme-preview.png` | Screenshot of the theme's demo content. |
