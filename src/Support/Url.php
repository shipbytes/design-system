<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

/**
 * A URL the host passes is usually a stranger's: a page an agent read, a
 * preview a reader pasted. `javascript:` in an href runs on a click, and
 * `data:` can carry a page. ds::link-preview decided first what may become a
 * link and an image; ds::source-card and ds::citation decide it the same way,
 * from here, so the rule cannot drift between them.
 */
final class Url
{
    /**
     * The URL as given and what may be done with it.
     *
     *   raw     the URL, leading and trailing space and control characters
     *           cut, as a browser would before reading the scheme
     *   safe    http or https with a host: it may be an href
     *   domain  the host without "www.", or the raw text when not safe
     *
     * @return array{raw: string, safe: bool, domain: string}
     */
    public static function read(mixed $url): array
    {
        $raw = trim(preg_replace('/[\x00-\x20]+/', ' ', (string) $url));
        $scheme = strtolower((string) parse_url($raw, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($raw, PHP_URL_HOST));
        $safe = in_array($scheme, ['http', 'https'], true) && $host !== '';

        return [
            'raw' => $raw,
            'safe' => $safe,
            'domain' => $safe ? preg_replace('/^www\./', '', $host) : $raw,
        ];
    }

    /**
     * An image's src, or null. An image may also be on the host's own path
     * or a data: image, which cannot run anything in an img element.
     */
    public static function picture(mixed $src): ?string
    {
        $src = trim((string) $src);
        $scheme = strtolower((string) parse_url($src, PHP_URL_SCHEME));

        return $src !== '' && ($scheme === '' || in_array($scheme, ['http', 'https'], true) || str_starts_with(strtolower($src), 'data:image/')) ? $src : null;
    }
}
