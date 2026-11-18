<?php

/** Dusk\Menu global as nav arrays for site/header.htm; [] unless menu_mode=mega. */
function dusk_mega_items(): array
{
    try {
        $menu = \Tailor\Models\GlobalRecord::inGlobal('Dusk\\Menu')->first();
    } catch (\Throwable $e) {
        if (!dusk_missing_blueprint($e)) {
            throw $e;
        }

        return [];
    }

    if (!$menu || $menu->menu_mode !== 'mega') {
        return [];
    }

    // No `active` flag: cached per site/locale, so the header derives it per request.
    $resolve = function ($item) {
        $link = null;
        if ($item->link ?? null) {
            $link = \Cms\Classes\PageManager::resolve($item->link);
        }
        $url = $link ? \Renick\Content\Classes\BlockRenderer::resolvePageLink((string) $item->link) : '';
        $label = trim((string) ($item->label ?? '')) ?: ($link->title ?? '');
        if ($url === '' || $label === '') {
            return null;
        }
        return [
            'label' => $label,
            'url' => $url,
            'description' => trim((string) ($item->description ?? '')),
            'icon' => trim((string) ($item->icon ?? '')),
        ];
    };

    $items = [];
    foreach ($menu->menu_items as $item) {
        if ($item->content_group === 'category') {
            $label = trim((string) ($item->label ?? ''));
            $children = [];
            foreach ($item->children ?? [] as $child) {
                if ($resolved = $resolve($child)) {
                    $children[] = $resolved;
                }
            }
            if ($label === '' || !$children) {
                continue;
            }

            $content = null;
            $hasContent = ($item->content_image ?? '') || trim((string) ($item->content_text ?? '')) !== '';
            if ($hasContent) {
                $content = [
                    'image' => (string) ($item->content_image ?? ''),
                    // The plugin's render-time rule: names and ids in the teaser must not clobber window/document properties
                    'html' => method_exists(\Renick\Content\Classes\Render\ReservedIds::class, 'scrubMarkup')
                        ? \Renick\Content\Classes\Render\ReservedIds::scrubMarkup((string) ($item->content_text ?? ''))
                        : (string) ($item->content_text ?? ''),
                    'button_label' => trim((string) ($item->content_button_label ?? '')),
                    'button_url' => dusk_safe_url((string) ($item->content_button_link ?? '')),
                ];
            }

            $items[] = [
                'label' => $label,
                'url' => '',
                'icon' => trim((string) ($item->icon ?? '')),
                'children' => $children,
                'content' => $content,
                'side' => ($item->content_side ?? 'right') === 'left' ? 'left' : 'right',
            ];
            continue;
        }

        if ($top = $resolve($item)) {
            $top['children'] = [];
            $top['content'] = null;
            $top['side'] = 'right';
            $items[] = $top;
        }
    }

    return $items;
}
