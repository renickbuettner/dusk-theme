<?php

/** JobPosting SEO for a Dusk\JobsPosition entry. */

require_once __DIR__ . '/page-seo.php';

if (!function_exists('dusk_job_seo')) {
    /**
     * @param  \Cms\Classes\Page|array  $page
     * @param  object  $entry  Dusk\JobsPosition EntryRecord
     */
    function dusk_job_seo($page, $entry, string $locale = 'en'): void
    {
        $brand = dusk_brand_name();

        $description = trim((string) ($entry->excerpt ?? ''));
        $coverUrl = dusk_media_url($entry->cover ?? null);

        $page['seoTitle'] = $entry->meta_title ?: $entry->title;
        $page['seoDescription'] = $entry->meta_description ?: $description;
        $page['seoType'] = 'article';
        $page['seoImage'] = $coverUrl;
        $page['seoNoindex'] = false;

        $posted = $entry->published_at_date ?? $entry->published_at ?? null;
        $validThrough = $entry->valid_through ?? null;
        $workplace = (string) ($entry->workplace_type ?? 'onsite');

        $jsonLd = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'JobPosting',
            'title' => (string) $entry->title,
            'description' => $description !== '' ? $description : (string) $entry->title,
            'datePosted' => $posted ? $posted->toIso8601String() : null,
            'validThrough' => $validThrough ? $validThrough->toIso8601String() : null,
            'employmentType' => $entry->employment_type ?: null,
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => trim((string) ($entry->hiring_org_name ?? '')) ?: $brand,
            ]),
            'identifier' => [
                '@type' => 'PropertyValue',
                'name' => $brand,
                'value' => (string) $entry->id,
            ],
            'inLanguage' => $locale,
        ], static fn ($v) => $v !== null && $v !== '' && $v !== []);

        if ($coverUrl) {
            $jsonLd['image'] = $coverUrl;
        }
        if (trim((string) ($entry->apply_url ?? '')) !== '') {
            $jsonLd['directApply'] = true;
        }

        if ($workplace !== 'remote') {
            $address = array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => trim((string) ($entry->job_city ?? '')) ?: null,
                'addressRegion' => trim((string) ($entry->job_region ?? '')) ?: null,
                'addressCountry' => trim((string) ($entry->job_country ?? '')) ?: null,
            ], static fn ($v) => $v !== null);
            if (count($address) > 1) {
                $jsonLd['jobLocation'] = ['@type' => 'Place', 'address' => $address];
            }
        }

        if (in_array($workplace, ['remote', 'hybrid'], true)) {
            $jsonLd['jobLocationType'] = 'TELECOMMUTE';
            $applicant = trim((string) ($entry->applicant_location ?? ''));
            if ($applicant !== '') {
                $jsonLd['applicantLocationRequirements'] = ['@type' => 'Country', 'name' => $applicant];
            }
        }

        $currency = trim((string) ($entry->salary_currency ?? ''));
        $min = $entry->salary_min ?? null;
        $max = $entry->salary_max ?? null;
        if ($currency !== '' && ($min !== null && $min !== '' || $max !== null && $max !== '')) {
            $value = array_filter([
                '@type' => 'QuantitativeValue',
                'minValue' => ($min !== null && $min !== '') ? (float) $min : null,
                'maxValue' => ($max !== null && $max !== '') ? (float) $max : null,
                'unitText' => $entry->salary_unit ?: 'YEAR',
            ], static fn ($v) => $v !== null);
            $jsonLd['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => $currency,
                'value' => $value,
            ];
        }

        $page['seoJsonLd'] = dusk_seo_json($jsonLd);
    }
}
