<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

/**
 * The split script on the server: which part each behaviour is in, which
 * parts this request's components asked for, and the parts' files.
 *
 * The classic script is a core, which every page loads, and a part per heavy
 * or rarely used behaviour (dist/js/, from resources/js/parts.json). A
 * component asks for its behaviour through Behaviour::data(), and one that
 * uses a part's directive alone through Behaviour::needs(); either records
 * the part here, and ds::scripts writes a script element for every part
 * recorded by the time it renders. In a layout that is after the page's
 * components, because Blade renders a component's slot, and a child view's
 * sections, before the layout around them. What it cannot see (a component
 * rendered after the include, or brought by a Livewire update) the core's
 * loader fetches in the browser.
 *
 * The record is per request: a scoped binding, which Octane and queue
 * workers flush between requests, as the missing-icons record is.
 */
final class ScriptParts
{
    /** @var array{parts: list<string>, names: array<string, string>}|null */
    private static ?array $manifest = null;

    /** @var array<string, string> part => content hash */
    private static array $hashes = [];

    /** @var array<string, string> part => file contents */
    private static array $sources = [];

    /** Record that this request's page uses these behaviours or directives. */
    public static function need(string ...$names): void
    {
        if (! function_exists('app') || ! app()->bound('blade-ui.script-parts')) {
            return;
        }

        $record = app('blade-ui.script-parts');
        foreach ($names as $name) {
            $part = self::partOf($name);
            if ($part !== null) {
                $record[$part] = true;
            }
        }
    }

    /**
     * The parts recorded so far in this request, in a fixed order.
     *
     * @return list<string>
     */
    public static function needed(): array
    {
        if (! function_exists('app') || ! app()->bound('blade-ui.script-parts')) {
            return [];
        }

        $parts = array_keys(app('blade-ui.script-parts')->getArrayCopy());
        sort($parts);

        return $parts;
    }

    /** The part a behaviour (dsName) or directive (ds-name) is in; null for the core. */
    public static function partOf(string $name): ?string
    {
        return self::manifest()['names'][$name] ?? null;
    }

    /** @return list<string> every part, without the core */
    public static function parts(): array
    {
        return self::manifest()['parts'];
    }

    /** Whether a name is the core or a part this build has. */
    public static function exists(string $part): bool
    {
        return $part === 'core' || in_array($part, self::parts(), true);
    }

    /** A part's file (or the core's), as served. */
    public static function source(string $part): string
    {
        return self::$sources[$part] ??= self::read("js/{$part}.js");
    }

    /** A part's source map. */
    public static function map(string $part): string
    {
        $path = self::dist("js/{$part}.js.map");

        return is_file($path) ? (string) file_get_contents($path) : '{}';
    }

    /** Sixteen hex characters of the file's content hash, as Scripts::hash(). */
    public static function hash(string $part): string
    {
        return self::$hashes[$part] ??= substr(hash('xxh128', self::source($part)), 0, 16);
    }

    /** @return array{parts: list<string>, names: array<string, string>} */
    private static function manifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        // Without a build, nothing is recorded and the page still renders;
        // ds::scripts is what says the build is missing.
        $path = self::dist('js/parts.json');
        $decoded = is_file($path) ? json_decode((string) file_get_contents($path), true) : [];

        return self::$manifest = [
            'parts' => array_values(array_filter((array) ($decoded['parts'] ?? []), 'is_string')),
            'names' => array_filter((array) ($decoded['names'] ?? []), 'is_string'),
        ];
    }

    private static function read(string $file): string
    {
        $path = self::dist($file);

        if (! is_file($path)) {
            // Only reachable from a checkout where `npm run build` never ran;
            // the composer package ships dist/.
            throw new \RuntimeException(
                "ds::scripts could not find dist/{$file}. Run `npm run build` in the shipbytes/blade-ui checkout."
            );
        }

        return (string) file_get_contents($path);
    }

    private static function dist(string $file): string
    {
        return __DIR__.'/../../dist/'.$file;
    }
}
