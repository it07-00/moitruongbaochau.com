<?php

namespace App\Support;

class OptimizedImage
{
    /** @param array<string, array{width: int, height: int, variants: array<int, string>}>|null $manifest */
    public function __construct(private ?array $manifest = null) {}

    public function forgetManifest(): void
    {
        $this->manifest = null;
    }

    public function html(?string $html): ?string
    {
        if (! $html || ! str_contains(strtolower($html), '<img')) {
            return $html;
        }

        return preg_replace_callback('/<img\b[^>]*>/i', function (array $match): string {
            $document = new \DOMDocument;
            $previous = libxml_use_internal_errors(true);
            try {
                $document->loadHTML('<?xml encoding="UTF-8">'.$match[0], LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
                $image = $document->getElementsByTagName('img')->item(0);
                if (! $image) {
                    return $match[0];
                }
                $attributes = $this->attributes($image->getAttribute('src'));
                foreach ($attributes as $name => $value) {
                    $image->setAttribute($name, (string) $value);
                }
                if (isset($attributes['srcset']) && ! $image->hasAttribute('sizes')) {
                    $image->setAttribute('sizes', '(min-width: 1024px) 800px, 100vw');
                }
                if (! $image->hasAttribute('loading')) {
                    $image->setAttribute('loading', 'lazy');
                }

                return $document->saveHTML($image);
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }, $html);
    }

    /** @return array{src: string, width?: int, height?: int, srcset?: string} */
    public function attributes(string $source): array
    {
        $sourceHost = parse_url($source, PHP_URL_HOST);
        if ($sourceHost && $sourceHost !== parse_url(asset('/'), PHP_URL_HOST)) {
            return ['src' => $source];
        }
        $path = ltrim(rawurldecode(parse_url($source, PHP_URL_PATH) ?: ''), '/');
        if ($this->manifest === null) {
            $this->manifest = [];
            foreach (['frontend-images.json', 'frontend-images.runtime.json'] as $name) {
                $file = public_path('assets/images/optimized/'.$name);
                if (is_file($file)) {
                    $entries = json_decode(file_get_contents($file), true);
                    if (is_array($entries)) {
                        $this->manifest = array_replace($this->manifest, $entries);
                    }
                }
            }
        }
        $image = $this->manifest[$path] ?? null;
        if (! $image) {
            return ['src' => $source];
        }
        $variants = array_filter($image['variants'] ?? [], function (string $path): bool {
            $file = public_path($path);

            return is_file($file) && is_readable($file);
        });
        if (empty($variants)) {
            return ['src' => $source, 'width' => $image['width'], 'height' => $image['height']];
        }
        ksort($variants, SORT_NUMERIC);

        return [
            'src' => asset(end($variants)),
            'width' => $image['width'],
            'height' => $image['height'],
            'srcset' => implode(', ', array_map(fn (int $width, string $path): string => asset($path).' '.$width.'w', array_keys($variants), $variants)),
        ];
    }
}
