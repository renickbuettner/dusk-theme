<?php
/** SEO vars for partials/seo/head.htm plus schema.org JSON-LD for Dusk\Page entries, shaped by `schema_type`. */

if (!function_exists('dusk_page_seo')) {
    /** Customizer brand name, 'Dusk' when unset. */
    function dusk_brand_name(): string
    {
        $themeData = \Cms\Classes\Theme::getActiveTheme()?->getCustomData();

        return trim((string) ($themeData->brand_name ?? '')) ?: 'Dusk';
    }

    /** Mediafinder path to an absolute URL. */
    function dusk_media_url(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // MediaLibrary::url() may return a relative URL (system.relative_links).
        try {
            return url(\Media\Classes\MediaLibrary::url($path));
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** H:MM / HH:MM to HH:MM, null when out of range; 24:00 only as a closing time. */
    function dusk_normalize_time(string $time, bool $isClose = false): ?string
    {
        [$h, $m] = array_map('intval', explode(':', $time));
        if ($h === 24 && $m === 0 && $isClose) {
            return '24:00';
        }
        if ($h > 23 || $m > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $h, $m);
    }

    /** Lines of `<days> <open>-<close>` (Mo-Fr 09:00-18:00, Mo,We,Fr) as OpeningHoursSpecification; bad lines are skipped. */
    function dusk_parse_hours(?string $raw): array
    {
        $dayMap = [
            'Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday',
            'Th' => 'Thursday', 'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday',
        ];
        $order = array_keys($dayMap);

        $specs = [];
        foreach (preg_split('/\r\n|\r|\n/', (string) $raw) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (!preg_match('/^(.+?)\s+(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})$/u', $line, $m)) {
                continue;
            }
            $opens = dusk_normalize_time($m[2]);
            $closes = dusk_normalize_time($m[3], true);
            if ($opens === null || $closes === null) {
                continue;
            }
            $dayPart = trim($m[1]);

            $days = [];
            foreach (explode(',', $dayPart) as $token) {
                $token = trim($token);
                if (preg_match('/^([A-Za-z]{2})\s*[-–]\s*([A-Za-z]{2})$/u', $token, $r)) {
                    $from = ucfirst(strtolower($r[1]));
                    $to = ucfirst(strtolower($r[2]));
                    $i = array_search($from, $order, true);
                    $j = array_search($to, $order, true);
                    if ($i !== false && $j !== false && $i <= $j) {
                        for ($k = $i; $k <= $j; $k++) {
                            $days[] = $order[$k];
                        }
                    }
                } else {
                    $abbr = ucfirst(strtolower($token));
                    if (isset($dayMap[$abbr])) {
                        $days[] = $abbr;
                    }
                }
            }
            if (!$days) {
                continue;
            }

            $specs[] = [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => array_values(array_map(fn ($d) => $dayMap[$d], array_unique($days))),
                'opens' => $opens,
                'closes' => $closes,
            ];
        }

        return $specs;
    }

    /** @return array<string, mixed> */
    function dusk_seo_blog_posting($entry, string $url, string $locale, string $brand, ?string $ogImage): array
    {
        $published = $entry->published_at_date ?? $entry->published_at ?? $entry->created_at ?? null;
        $modified = $entry->updated_at ?? null;
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $entry->title,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'inLanguage' => $locale,
        ];
        if ($entry->meta_description) {
            $jsonLd['description'] = $entry->meta_description;
        }
        if ($ogImage) {
            $jsonLd['image'] = $ogImage;
        }
        if ($published) {
            $jsonLd['datePublished'] = $published->toIso8601String();
        }
        if ($modified) {
            $jsonLd['dateModified'] = $modified->toIso8601String();
        }
        $author = ['@type' => 'Person', 'name' => trim((string) ($entry->article_author ?? '')) ?: $brand];
        if ($authorUrl = trim((string) ($entry->article_author_url ?? ''))) {
            $author['url'] = $authorUrl;
        }
        $jsonLd['author'] = $author;
        $jsonLd['publisher'] = ['@type' => 'Organization', 'name' => $brand];

        return $jsonLd;
    }

    /** @return array<string, mixed> */
    function dusk_seo_organization($entry, string $siteUrl, string $brand): array
    {
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => trim((string) ($entry->org_name ?? '')) ?: $brand,
            'url' => $siteUrl,
        ];
        if ($logo = dusk_media_url($entry->org_logo ?? null)) {
            $jsonLd['logo'] = $logo;
        }
        if ($email = trim((string) ($entry->org_email ?? ''))) {
            $jsonLd['email'] = $email;
        }
        if ($phone = trim((string) ($entry->org_phone ?? ''))) {
            $jsonLd['telephone'] = $phone;
        }
        $sameAs = array_values(array_filter(array_map('trim',
            preg_split('/\r\n|\r|\n/', (string) ($entry->org_same_as ?? '')))));
        if ($sameAs) {
            $jsonLd['sameAs'] = $sameAs;
        }

        return $jsonLd;
    }

    /** @return array<string, mixed> */
    function dusk_seo_local_business($entry, string $url, string $brand, ?string $ogImage): array
    {
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            'name' => trim((string) ($entry->org_name ?? '')) ?: ($entry->title ?: $brand),
            'url' => $url,
        ];
        $address = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => trim((string) ($entry->lb_street ?? '')) ?: null,
            'addressLocality' => trim((string) ($entry->lb_city ?? '')) ?: null,
            'postalCode' => trim((string) ($entry->lb_zip ?? '')) ?: null,
            'addressCountry' => trim((string) ($entry->lb_country ?? '')) ?: null,
        ], fn ($v) => $v !== null);
        if (count($address) > 1) {
            $jsonLd['address'] = $address;
        }
        if ($phone = trim((string) ($entry->lb_phone ?? ''))) {
            $jsonLd['telephone'] = $phone;
        }
        $lat = trim((string) ($entry->lb_lat ?? ''));
        $lng = trim((string) ($entry->lb_lng ?? ''));
        if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) {
            $jsonLd['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => round((float) $lat, 5),
                'longitude' => round((float) $lng, 5),
            ];
        }
        if ($price = trim((string) ($entry->lb_price_range ?? ''))) {
            $jsonLd['priceRange'] = $price;
        }
        if ($hours = dusk_parse_hours($entry->lb_hours ?? null)) {
            $jsonLd['openingHoursSpecification'] = $hours;
        }
        if ($ogImage) {
            $jsonLd['image'] = $ogImage;
        }

        return $jsonLd;
    }

    /** @return array<string, mixed> WebPage, AboutPage and ContactPage share one skeleton. */
    function dusk_seo_web_page($entry, string $type, string $url, string $locale, string $brand, string $siteUrl): array
    {
        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => in_array($type, ['AboutPage', 'ContactPage'], true) ? $type : 'WebPage',
            'name' => $entry->meta_title ?: $entry->title,
            'url' => $url,
            'inLanguage' => $locale,
            'isPartOf' => ['@type' => 'WebSite', 'name' => $brand, 'url' => $siteUrl],
        ];
        if ($entry->meta_description) {
            $jsonLd['description'] = $entry->meta_description;
        }
        if ($modified = $entry->updated_at ?? null) {
            $jsonLd['dateModified'] = $modified->toIso8601String();
        }

        return $jsonLd;
    }

    /** Sets the seo* vars and the JSON-LD string on $page (ArrayAccess). */
    function dusk_page_seo($page, $entry, string $locale = 'en'): void
    {
        if (!$entry) {
            return;
        }

        $brand = dusk_brand_name();
        $url = \Request::url();
        $ogImage = dusk_media_url($entry->og_image ?? null);

        $page['seoTitle'] = $entry->meta_title ?: $entry->title;
        $page['seoDescription'] = $entry->meta_description ?: null;
        // canonical_url wins over the page's own URL.
        $canonical = trim((string) ($entry->canonical_url ?? ''));
        $page['seoUrl'] = $canonical !== '' ? $canonical : $url;
        $page['seoType'] = 'website';
        $page['seoImage'] = $ogImage;
        $page['seoNoindex'] = (bool) ($entry->seo_noindex ?? false);

        $type = (string) ($entry->schema_type ?: 'WebPage');
        $siteUrl = url('/');
        $jsonLd = match ($type) {
            'BlogPosting' => dusk_seo_blog_posting($entry, $url, $locale, $brand, $ogImage),
            'Organization' => dusk_seo_organization($entry, $siteUrl, $brand),
            'LocalBusiness' => dusk_seo_local_business($entry, $url, $brand, $ogImage),
            default => dusk_seo_web_page($entry, $type, $url, $locale, $brand, $siteUrl),
        };

        $page['seoJsonLd'] = dusk_seo_json($jsonLd);
    }

    /** HEX_TAG|HEX_AMP: emitted |raw inside <script>, so a literal </script> in a field must not break out. */
    function dusk_seo_json(array $jsonLd): string
    {
        return json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    }
}
