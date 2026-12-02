<?php

/** Shared onStart() for every Dusk layout: combined assets, customizer look and the cached chrome. */

if (!function_exists('dusk_boot')) {
    function dusk_boot($layout): void
    {
        $layout['seoUrl'] = \Request::url();

        $layout['duskCss'] = \System\Classes\CombineAssets::combine([
            dusk_asset('dist/dusk.css'),
        ]);
        $layout['duskShopCss'] = dusk_needs_shop_css($layout)
            ? \System\Classes\CombineAssets::combine([dusk_asset('dist/dusk-shop.css')])
            : null;
        $layout['duskScripts'] = \System\Classes\CombineAssets::combine([
            '$/renick/content/assets/frontend/renick-content.js',
            dusk_asset('js/dusk.js'),
        ]);

        require_once dusk_path('partials/site/look.php');
        $layout['duskLook'] = dusk_look();

        require_once dusk_path('partials/site/chrome.php');
        $chrome = dusk_chrome();
        $layout['duskNavPages'] = $chrome['nav'];
        $layout['duskFooterPages'] = $chrome['footer'];
        $layout['duskSettings'] = $chrome['settings'];
        $layout['duskMegaItems'] = $chrome['mega'];

        // Per-URL, so kept out of the chrome cache.
        $layout['duskCurrentUrl'] = rtrim(\Request::url(), '/');

        dusk_listen_preview_assets();
    }
}

if (!function_exists('dusk_needs_shop_css')) {
    /** The shop sheet only styles Mall's own component partials, so it follows the shop layout or a Mall component on the page. */
    function dusk_needs_shop_css($layout): bool
    {
        $page = $layout->controller->getPage();
        if ($page && $page->layout === 'shop') {
            return true;
        }

        $components = array_merge((array) ($layout->components ?? []), (array) ($page->components ?? []));
        foreach ($components as $component) {
            if (str_starts_with(get_class($component), 'OFFLINE\\Mall\\')) {
                return true;
            }
        }

        return false;
    }
}

if (!function_exists('dusk_listen_preview_assets')) {
    /** Editor preview: no Bootstrap fallback, block CSS in its own layer; registered here because the preview runs the layout first. */
    function dusk_listen_preview_assets(): void
    {
        static $registered = false;
        if ($registered || !class_exists(\Renick\Content\Classes\PreviewAssets::class)) {
            return;
        }
        $registered = true;

        \Event::listen('renick.content.resolvePreviewAssets', function (\Renick\Content\Classes\PreviewAssets $assets) {
            $assets->withoutBootstrap()->layerBlockCss('renick-content');
        });
    }
}
