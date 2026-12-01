<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

use Illuminate\Foundation\Vite;

/**
 * The page's Content Security Policy nonce, as Laravel's Vite helper holds it
 * (Vite::useCspNonce()), for an inline script a view prints without a
 * `nonce` prop of its own (ds::stat-tile's count-up).
 */
final class Nonce
{
    public static function vite(): ?string
    {
        if (! class_exists(Vite::class) || ! app()->bound(Vite::class)) {
            return null;
        }

        return app(Vite::class)->cspNonce();
    }

    /** ` nonce="…"` when there is one, else nothing: the tag stays as it was. */
    public static function attribute(): string
    {
        $nonce = self::vite();

        return $nonce ? ' nonce="'.e($nonce).'"' : '';
    }
}
