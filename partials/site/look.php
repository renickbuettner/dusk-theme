<?php

/** Theme customizer values as <html> attributes and the CSS custom properties dusk.css reads. */

if (!function_exists('dusk_look')) {
    /**
     * @return array{mode: string, font: string, corners: string, primary: string, style: string}
     */
    function dusk_look(): array
    {
        $data = \Cms\Classes\Theme::getActiveTheme()?->getCustomData();

        $pick = function (string $key, array $allowed, string $default) use ($data): string {
            $value = (string) ($data->{$key} ?? '');

            return in_array($value, $allowed, true) ? $value : $default;
        };

        $primary = strtolower(trim((string) ($data->primary_color ?? '')));
        if (!preg_match('/^#[0-9a-f]{6}$/', $primary)) {
            $primary = '#4f6b52';
        }

        require_once __DIR__ . '/contrast.php';
        $style = ':root{--dusk-primary:' . $primary;
        foreach (\DuskContrast::properties($primary) as $name => $value) {
            $style .= ';' . $name . ':' . $value;
        }

        return [
            'mode' => $pick('color_mode', ['system', 'light', 'dark'], 'system'),
            'font' => $pick('font_pair', ['jakarta', 'fraunces', 'instrument'], 'jakarta'),
            'corners' => $pick('corner_style', ['sharp', 'soft', 'round'], 'round'),
            'primary' => $primary,
            // Validated hex only, so it prints unescaped inside <style>.
            'style' => $style . '}',
        ];
    }
}
