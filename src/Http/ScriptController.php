<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Http;

use Illuminate\Http\Request;
use Shipbytes\BladeUi\Support\ScriptParts;
use Shipbytes\BladeUi\View\Components\Scripts;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the package's script at the URLs ds::scripts writes: the core and
 * each part of the split classic build (dist/js/), the single-file build
 * (dist/blade-ui.global.js), and the source map beside each.
 *
 * The hash in a URL is the file's content hash, so a URL never changes
 * meaning: a browser may keep it for a year without asking again, and a
 * `composer update` that changes a file changes its URL with it. That is
 * the failure a published copy in public/ has and this does not: there, the
 * old script keeps running after an update and nothing says so.
 *
 * A controller rather than closures so the routes survive `route:cache` on
 * any Laravel version, and registered by the provider outside the `web` group,
 * so no session is started, no cookie is set and no CSRF or auth middleware
 * stands in front of a static file.
 */
final class ScriptController
{
    /** The single file: every behaviour. */
    public function __invoke(Request $request, string $hash): Response
    {
        return $this->serve($request, Scripts::source(), Scripts::hash(), $hash, 'text/javascript', 'blade-ui.'.Scripts::hash().'.js.map');
    }

    /** The single file's source map, for the browser's developer tools. */
    public function map(Request $request, string $hash): Response
    {
        return $this->serve($request, Scripts::map(), Scripts::hash(), $hash, 'application/json');
    }

    /** The core, or one part, of the split build. */
    public function part(Request $request, string $part, string $hash): Response
    {
        abort_unless(ScriptParts::exists($part), 404);

        $current = ScriptParts::hash($part);

        return $this->serve($request, ScriptParts::source($part), $current, $hash, 'text/javascript', "blade-ui.{$part}.{$current}.js.map");
    }

    /** A part's source map. */
    public function partMap(Request $request, string $part, string $hash): Response
    {
        abort_unless(ScriptParts::exists($part), 404);

        return $this->serve($request, ScriptParts::map($part), ScriptParts::hash($part), $hash, 'application/json');
    }

    private function serve(Request $request, string $body, string $current, string $asked, string $type, ?string $map = null): Response
    {
        $response = new Response($body, 200, [
            'Content-Type' => $type.'; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setEtag($current);

        // A file is minified. Its map, at the same address plus `.map`, is
        // what the browser's tools read to show the readable text; a header
        // rather than a comment in the file, so the hash stays the file's own
        // and the inline form carries nothing pointing at a route.
        if ($map !== null) {
            $response->headers->set('SourceMap', $map);
        }

        if (hash_equals($current, $asked)) {
            $response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');
        } else {
            // A page rendered before the last deploy still names the old hash.
            // It gets today's file, so it works, but marked for revalidation:
            // caching it as immutable would pin the new file to the old URL.
            $response->headers->set('Cache-Control', 'no-cache');
        }

        $response->isNotModified($request);

        return $response;
    }
}
