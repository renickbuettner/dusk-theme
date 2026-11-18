<?php

/** Site chrome cached per site, locale and origin; plain arrays only. */

if (!function_exists('dusk_missing_blueprint')) {
    /** Tailor throws this plain ExceptionBase for an uninstalled handle. */
    function dusk_missing_blueprint(\Throwable $e): bool
    {
        return $e instanceof \October\Rain\Exception\ExceptionBase
            && preg_match('/^(Section|Global) handle \[[^\]]+\] not found$/', $e->getMessage()) === 1;
    }
}

require_once __DIR__ . '/menu-items.php';

if (!function_exists('dusk_safe_url')) {
    /** Editor-entered link, scheme-checked like |rc_url; '' when unsafe. */
    function dusk_safe_url(string $url): string
    {
        return class_exists(\Renick\Content\Classes\Render\UrlHelpers::class)
            ? \Renick\Content\Classes\Render\UrlHelpers::safeUrl($url)
            : '';
    }
}

if (!function_exists('dusk_chrome')) {
    function dusk_chrome(): array
    {
        $build = fn () => [
            'nav' => dusk_nav_pages(),
            'footer' => dusk_footer_pages(),
            'settings' => dusk_settings(),
            'mega' => dusk_mega_items(),
        ];

        // Failure renders bare chrome for this request only: caching the fallback would freeze an outage until the next invalidation.
        try {
            if (!class_exists(\Renick\Content\Classes\CacheManager::class)) {
                return $build();
            }

            // Context site, not the active one: the editor preview queries another site's pages via Site::withContext().
            $site = \Site::getSiteFromContext() ?: \Site::getActiveSite();
            $key = 'dusk:chrome:' . ($site->id ?? '-') . ':' . ($site->locale ?? 'en')
                . ':' . \Renick\Content\Classes\BlockRenderer::requestOrigin();

            return \Renick\Content\Classes\CacheManager::remember(\Renick\Content\Classes\CacheManager::NS_CHROME, $key, null, $build);
        } catch (\Throwable $e) {
            if (class_exists(\Renick\Content\Classes\Diagnostics::class)) {
                \Renick\Content\Classes\Diagnostics::swallowed($e, 'dusk.chrome');
            }

            return ['nav' => [], 'footer' => [], 'settings' => null, 'mega' => []];
        }
    }

    /**
     * @param  callable(\Illuminate\Database\Eloquent\Builder): void  $scope
     * @return list<array{fullslug: string, title: string}>
     */
    function dusk_published_pages(callable $scope): array
    {
        try {
            $query = \Tailor\Models\EntryRecord::inSection('Dusk\\Page')->applyPublishedStatus();
            $scope($query);

            return $query->orderBy('nest_left')
                ->get()
                ->map(fn ($p) => ['fullslug' => (string) $p->fullslug, 'title' => (string) $p->title])
                // A page without a fullslug would link to the route's "default" placeholder, a 404.
                ->filter(fn ($p) => $p['fullslug'] !== '')
                ->values()
                ->all();
        } catch (\Throwable $e) {
            if (!dusk_missing_blueprint($e)) {
                throw $e;
            }

            return [];
        }
    }

    /** Top-level published pages in tree order, home and hide_from_nav excluded. */
    function dusk_nav_pages(): array
    {
        return dusk_published_pages(fn ($q) => $q
            ->whereNull('parent_id')
            ->where('slug', '<>', 'home')
            ->where(fn ($w) => $w->whereNull('hide_from_nav')->orWhere('hide_from_nav', 0)));
    }

    /** Published pages flagged show_in_footer (imprint, privacy, ...). */
    function dusk_footer_pages(): array
    {
        return dusk_published_pages(fn ($q) => $q->where('show_in_footer', 1));
    }

    /**
     * Null booleans stay null so `?? true` in the templates tells "unset" from an explicit false.
     *
     * @return array<string, mixed>|null
     */
    function dusk_settings(): ?array
    {
        try {
            $s = \Tailor\Models\GlobalRecord::inGlobal('Dusk\\Theme')->first();
        } catch (\Throwable $e) {
            if (!dusk_missing_blueprint($e)) {
                throw $e;
            }
            $s = null;
        }
        if (!$s) {
            return null;
        }

        $footerLinks = [];
        foreach ($s->footer_links ?? [] as $link) {
            $label = trim((string) ($link->label ?? ''));
            $url = dusk_safe_url((string) ($link->url ?? ''));
            if ($label !== '' && $url !== '') {
                $footerLinks[] = ['label' => $label, 'url' => $url];
            }
        }

        return [
            'show_header_cta' => $s->show_header_cta,
            'header_cta_url' => dusk_safe_url((string) $s->header_cta_url),
            'header_cta_label' => $s->header_cta_label,
            'footer_links' => $footerLinks,
            'blog_layout' => $s->blog_layout,
            'blog_per_page' => $s->blog_per_page,
        ];
    }
}
