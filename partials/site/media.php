<?php

/** Cropped media images with a srcset via the plugin's resizer. */

if (!function_exists('dusk_image')) {
    /**
     * Largest candidate equals src so its thumbnail is reused.
     *
     * @param  int[]  $widths  candidate widths, ascending; '' srcset when empty or the image cannot be resized
     * @return array{src: string, srcset: string, webp: string}
     */
    function dusk_image(?string $path, int $width, int $height, array $widths = []): array
    {
        $path = trim((string) $path);
        if ($path === '' || !class_exists(\Renick\Content\Classes\BlockRenderer::class)) {
            return ['src' => $path === '' ? '' : (string) \Media\Classes\MediaLibrary::url($path), 'srcset' => '', 'webp' => ''];
        }

        $options = ['mode' => 'crop', 'quality' => 80];

        $srcset = static fn (array $extra): string => $widths
            ? \Renick\Content\Classes\BlockRenderer::srcset($path, $widths, ['ratio' => $height / $width] + $extra + $options)
            : '';

        return [
            'src' => \Renick\Content\Classes\BlockRenderer::resizeUrl($path, $width, $height, $options),
            'srcset' => $srcset([]),
            'webp' => $srcset(['extension' => 'webp']),
        ];
    }
}
