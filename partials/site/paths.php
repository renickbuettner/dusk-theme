<?php
/** Dusk's folder is `renick-dusk` from the Marketplace and the parent's on a child theme, so never hardcode it. */

if (!function_exists('dusk_paths_use')) {
    /** Takes the rendering controller's root theme; getActiveTheme() differs on Tailor preview renders. */
    function dusk_paths_use(\Cms\Classes\Theme $theme): void
    {
        dusk_dir($theme->getDirName());
    }
}

if (!function_exists('dusk_layout_boot')) {
    /** The layouts' onStart(): resolve Dusk's folder from the root theme, then run the shared boot. */
    function dusk_layout_boot($layout, \Cms\Classes\Theme $theme): void
    {
        dusk_paths_use($theme);
        require_once dusk_path('partials/site/boot.php');
        dusk_boot($layout);
    }
}

if (!function_exists('dusk_dir')) {
    /** Falls back to the active theme's root so a page rendered without Dusk's layout still resolves. */
    function dusk_dir(?string $setTo = null): string
    {
        static $dirName = null;

        if ($setTo !== null) {
            return $dirName = $setTo;
        }

        if ($dirName !== null) {
            return $dirName;
        }

        $theme = \Cms\Classes\Theme::getActiveTheme();
        while ($theme && ($parent = $theme->getParentTheme())) {
            $theme = $parent;
        }

        return $dirName = $theme ? $theme->getDirName() : 'dusk';
    }
}

if (!function_exists('dusk_path')) {
    /** Absolute path inside Dusk. */
    function dusk_path(string $relative = ''): string
    {
        $base = themes_path(dusk_dir());

        return $relative === '' ? $base : $base . '/' . ltrim($relative, '/');
    }
}

if (!function_exists('dusk_asset')) {
    /** CombineAssets `~/` alias for a file under assets/. */
    function dusk_asset(string $relative): string
    {
        return '~/themes/' . dusk_dir() . '/assets/' . ltrim($relative, '/');
    }
}

if (!function_exists('dusk_locale')) {
    /** `$this->site` is unset in onStart, so page code reads the locale here. */
    function dusk_locale(): string
    {
        $locale = \Site::getActiveSite()?->locale ?: \App::getLocale();

        return is_string($locale) && $locale !== '' ? $locale : 'en';
    }
}
