/* {{NAME}}: palette overrides on top of Dusk. Loaded after dusk.css via partials/site/head-extra.htm.
   The primary color comes from the theme customizer; set only what the customizer cannot. */
:root {
    --dusk-bg: {{BG}};
    --dusk-surface: {{SURFACE}};
    --dusk-sunken: {{SUNKEN}};
    --dusk-soft: {{SOFT}};
    --dusk-ink: {{INK}};
    --dusk-muted: {{MUTED}};
    --dusk-line: {{LINE}};
    --dusk-accent: {{ACCENT}};
    --dusk-accent-soft: {{ACCENT_SOFT}};
    --dusk-accent-ink: {{ACCENT_INK}};
}

/* Dark mode: both selectors, like Dusk's tokens.css (explicit toggle, then system preference). */
[data-mode="dark"] {
    --dusk-bg: {{DARK_BG}};
    --dusk-surface: {{DARK_SURFACE}};
    --dusk-sunken: {{DARK_SUNKEN}};
    --dusk-soft: {{DARK_SOFT}};
    --dusk-ink: {{DARK_INK}};
    --dusk-muted: {{DARK_MUTED}};
    --dusk-line: {{DARK_LINE}};
    --dusk-accent: {{DARK_ACCENT}};
    --dusk-accent-soft: {{DARK_ACCENT_SOFT}};
    --dusk-accent-ink: {{DARK_ACCENT_INK}};
}

@media (prefers-color-scheme: dark) {
    :root:not([data-mode]) {
        --dusk-bg: {{DARK_BG}};
        --dusk-surface: {{DARK_SURFACE}};
        --dusk-sunken: {{DARK_SUNKEN}};
        --dusk-soft: {{DARK_SOFT}};
        --dusk-ink: {{DARK_INK}};
        --dusk-muted: {{DARK_MUTED}};
        --dusk-line: {{DARK_LINE}};
        --dusk-accent: {{DARK_ACCENT}};
        --dusk-accent-soft: {{DARK_ACCENT_SOFT}};
        --dusk-accent-ink: {{DARK_ACCENT_INK}};
    }
}
