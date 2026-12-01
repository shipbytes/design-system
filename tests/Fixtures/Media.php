<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests\Fixtures;

/**
 * The media the photo, lightbox and audio specimens show: six drawn
 * "photos" (SVG, under a kilobyte each, of the sizes and shapes real photos
 * come in) and 90 seconds of silence, all in tests/Fixtures/media and made
 * here, so no specimen, test or screenshot fetches anything.
 *
 * The audio was made with
 *   ffmpeg -f lavfi -i anullsrc=r=8000:cl=mono -t 90 -c:a libvorbis -q:a -1 silence.ogg
 *
 * Pages opened from disk (the docs images, the gallery) take them as data
 * URIs; the behaviour suite serves them from http://localhost/_media/, so
 * it can delay or fail one.
 */
final class Media
{
    public const PHOTOS = [
        ['file' => 'harbour.svg', 'width' => 1600, 'height' => 1067, 'alt' => 'Two fishing boats in a calm harbour at sunrise', 'caption' => 'Morning in the harbour'],
        ['file' => 'forest.svg', 'width' => 1067, 'height' => 1600, 'alt' => 'Pine trees on a hillside', 'caption' => 'The ridge path'],
        ['file' => 'dunes.svg', 'width' => 1600, 'height' => 900, 'alt' => 'Sand dunes under a pale sun', 'caption' => null],
        ['file' => 'city.svg', 'width' => 1200, 'height' => 1200, 'alt' => 'Tower blocks against a dusk sky', 'caption' => 'From the roof, 9pm'],
        ['file' => 'lake.svg', 'width' => 1600, 'height' => 1200, 'alt' => 'A mountain lake below a snow-capped peak', 'caption' => null],
        ['file' => 'meadow.svg', 'width' => 1000, 'height' => 1400, 'alt' => 'Wild flowers in a meadow', 'caption' => 'June'],
    ];

    public static function uri(string $file): string
    {
        $type = str_ends_with($file, '.svg') ? 'image/svg+xml' : (str_ends_with($file, '.ogg') ? 'audio/ogg' : 'application/octet-stream');

        return "data:{$type};base64,".base64_encode((string) file_get_contents(__DIR__.'/media/'.$file));
    }

    /**
     * Rows for ds::photo-grid: as data URIs, or at `$base` (a URL ending in
     * a slash), whose thumbnails are the same file asked for as ?thumb, so a
     * test can hold the full image back and still show the thumbnail.
     *
     * @return list<array<string, mixed>>
     */
    public static function photos(?string $base = null, int $count = 6): array
    {
        return array_map(fn (array $p) => [
            'src' => $base === null ? self::uri($p['file']) : $base.$p['file'],
            'thumb' => $base === null ? null : $base.$p['file'].'?thumb',
            'alt' => $p['alt'],
            'width' => $p['width'],
            'height' => $p['height'],
            'caption' => $p['caption'],
        ], array_slice(self::PHOTOS, 0, $count));
    }

    public static function audio(?string $base = null): string
    {
        return $base === null ? self::uri('silence.ogg') : $base.'silence.ogg';
    }

    /**
     * Peaks such as a host computes from a recording: speech-like bursts and
     * pauses, the same every run.
     *
     * @return list<float>
     */
    public static function waveform(int $bars = 72): array
    {
        $peaks = [];
        for ($i = 0; $i < $bars; $i++) {
            $phrase = abs(sin($i / 7.0)) ** 0.6;
            $syllable = 0.55 + 0.45 * abs(sin($i * 1.7) * cos($i * 0.9));
            $peaks[] = round($phrase * $syllable, 3);
        }

        return $peaks;
    }
}
