<?php

/** WCAG contrast for the customizer's primary color; mixes run in OKLab to match tokens.css color-mix(). */

if (!class_exists('DuskContrast')) {
    class DuskContrast
    {
        public const AA = 4.5;

        private const LIGHT_SURFACES = ['#f5f0e8', '#fbf8f3', '#ece4d7'];
        private const DARK_SURFACES = ['#141813', '#1c211b', '#242b23'];

        /** @return array<string, string> custom properties for both modes */
        public static function properties(string $primary): array
        {
            $key = self::cacheKey($primary);
            try {
                $cached = \Cache::get($key);
                if (is_array($cached) && $cached !== [] && !array_filter($cached, fn ($v) => !is_string($v))) {
                    return $cached;
                }
            } catch (\Throwable $e) {
                $key = null;
            }

            $properties = self::compute($primary);
            if ($key !== null) {
                try {
                    \Cache::put($key, $properties, 86400 * 30);
                } catch (\Throwable $e) {
                    // an unavailable store only costs the recompute
                }
            }

            return $properties;
        }

        /** Includes this file's hash: a changed search must not serve the old tokens. */
        public static function cacheKey(string $primary): string
        {
            return 'dusk.contrast.' . substr(md5_file(__FILE__) ?: '', 0, 12) . '.' . $primary;
        }

        /** @return array<string, string> */
        private static function compute(string $primary): array
        {
            $light = self::pair($primary, false);
            $dark = self::pair($primary, true);
            $brandInk = self::bestOn($primary, ['#fbf8f3', '#10130f', '#000000']);
            $tile = self::tileOn($primary, $brandInk);

            return [
                '--dusk-ui-l' => $light['ui'],
                '--dusk-fill-l' => $light['fill'],
                '--dusk-on-l' => $light['on'],
                '--dusk-ui-d' => $dark['ui'],
                '--dusk-on-d' => $dark['on'],
                '--dusk-brand-ink' => $brandInk,
                '--dusk-brand-tile' => $tile,
                '--dusk-brand-muted' => self::mutedOn($primary, $brandInk, $tile),
                '--dusk-brand-on' => self::bestOn($brandInk, ['#1f2a22', '#fbf8f3', '#000000', '#ffffff']),
            ];
        }

        /** @return array{ui: string, fill: string, on: string} link/chip color, filled-button color and its text color */
        public static function pair(string $primary, bool $dark): array
        {
            $surfaces = $dark ? self::DARK_SURFACES : self::LIGHT_SURFACES;
            $surfaces[] = self::mix($primary, $dark ? 26 : 14, $surfaces[1]);
            $toward = $dark ? '#ffffff' : '#000000';
            $texts = $dark ? ['#10130f', '#ffffff', '#000000'] : ['#ffffff', '#10130f', '#000000'];

            $start = $dark ? self::mix($primary, 62, '#ffffff') : $primary;
            $ui = $start;
            for ($step = 2; $step <= 100 && !self::passes($ui, $surfaces); $step += 2) {
                $ui = self::mix($start, 100 - $step, $toward);
            }

            $fill = $dark ? $ui : $primary;
            $base = $fill;
            for ($step = 2; $step <= 100 && self::textOn($fill, $texts, true) === null; $step += 2) {
                $fill = self::mix($base, 100 - $step, $toward);
            }
            if ($dark) {
                $ui = $fill;
            }

            return ['ui' => $ui, 'fill' => $fill, 'on' => self::textOn($fill, $texts, true) ?? $texts[0]];
        }

        /** Opaque card fill: ink tinted into the brand color as far as ink text still reaches AA. */
        public static function tileOn(string $primary, string $ink): string
        {
            for ($pct = 12; $pct > 0; $pct--) {
                $tile = self::mix($ink, $pct, $primary);
                if (self::ratio($ink, $tile) >= self::AA + 0.1) {
                    return $tile;
                }
            }

            return $primary;
        }

        /** Opaque dimmed ink for secondary text on the brand color and its tiles. */
        public static function mutedOn(string $primary, string $ink, ?string $tile = null): string
        {
            $grounds = [$primary, $tile ?? $primary];
            for ($pct = 78; $pct <= 100; $pct += 2) {
                $muted = self::mix($ink, $pct, $primary);
                if (min(array_map(fn ($g) => self::ratio($muted, $g), $grounds)) >= self::AA + 0.1) {
                    return $muted;
                }
            }

            return $ink;
        }

        public static function ratio(string $a, string $b): float
        {
            $la = self::luminance($a);
            $lb = self::luminance($b);

            return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
        }

        private static function bestOn(string $bg, array $candidates): string
        {
            return self::textOn($bg, $candidates, false)
                ?? array_reduce($candidates, fn ($best, $c) => $best === null || self::ratio($c, $bg) > self::ratio($best, $bg) ? $c : $best);
        }

        private static function textOn(string $bg, array $candidates, bool $hover): ?string
        {
            $grounds = $hover ? [$bg, self::mix($bg, 86, '#000000')] : [$bg];
            foreach ($candidates as $candidate) {
                if (min(array_map(fn ($ground) => self::ratio($candidate, $ground), $grounds)) >= self::AA) {
                    return $candidate;
                }
            }

            return null;
        }

        private static function passes(string $fg, array $surfaces): bool
        {
            foreach ($surfaces as $surface) {
                if (self::ratio($fg, $surface) < self::AA) {
                    return false;
                }
            }

            return true;
        }

        private static function luminance(string $hex): float
        {
            [$r, $g, $b] = self::linear(self::rgb($hex));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        }

        /**
         * @param  float[]  $rgb  sRGB 0..1
         * @return float[]
         */
        private static function linear(array $rgb): array
        {
            return array_map(fn ($c) => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);
        }

        /** @return float[] sRGB 0..1 */
        private static function rgb(string $hex): array
        {
            return [hexdec(substr($hex, 1, 2)) / 255, hexdec(substr($hex, 3, 2)) / 255, hexdec(substr($hex, 5, 2)) / 255];
        }

        /** color-mix(in oklab, $a $pct%, $b) */
        public static function mix(string $a, int $pct, string $b): string
        {
            $la = self::toOklab(self::rgb($a));
            $lb = self::toOklab(self::rgb($b));
            $t = $pct / 100;
            $lab = [];
            foreach ([0, 1, 2] as $i) {
                $lab[$i] = $la[$i] * $t + $lb[$i] * (1 - $t);
            }

            return self::fromOklab($lab);
        }

        private static function toOklab(array $rgb): array
        {
            [$r, $g, $b] = self::linear($rgb);
            $l = (0.4122214708 * $r + 0.5363325363 * $g + 0.0514459929 * $b) ** (1 / 3);
            $m = (0.2119034982 * $r + 0.6806995451 * $g + 0.1073969566 * $b) ** (1 / 3);
            $s = (0.0883024619 * $r + 0.2817188376 * $g + 0.6299787005 * $b) ** (1 / 3);

            return [
                0.2104542553 * $l + 0.7936177850 * $m - 0.0040720468 * $s,
                1.9779984951 * $l - 2.4285922050 * $m + 0.4505937099 * $s,
                0.0259040371 * $l + 0.7827717662 * $m - 0.8086757660 * $s,
            ];
        }

        private static function fromOklab(array $lab): string
        {
            [$L, $A, $B] = $lab;
            $l = ($L + 0.3963377774 * $A + 0.2158037573 * $B) ** 3;
            $m = ($L - 0.1055613458 * $A - 0.0638541728 * $B) ** 3;
            $s = ($L - 0.0894841775 * $A - 1.2914855480 * $B) ** 3;
            $lin = [
                4.0767416621 * $l - 3.3077115913 * $m + 0.2309699292 * $s,
                -1.2684380046 * $l + 2.6097574011 * $m - 0.3413193965 * $s,
                -0.0041960863 * $l - 0.7034186147 * $m + 1.7076147010 * $s,
            ];

            $hex = '#';
            foreach ($lin as $c) {
                $c = max(0.0, min(1.0, $c));
                $c = $c <= 0.0031308 ? $c * 12.92 : 1.055 * $c ** (1 / 2.4) - 0.055;
                $hex .= sprintf('%02x', (int) round($c * 255));
            }

            return $hex;
        }
    }
}
