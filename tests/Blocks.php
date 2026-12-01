<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * Blocks: whole screens assembled from the components, kept as docs examples.
 *
 * A block ships nothing. It is a folder under scripts/blocks/<slug>:
 *
 *   block.php        what the harness needs to render it (see below)
 *   views/…          the host's views, at the paths a host would keep them
 *                    under resources/views. THESE are the single source: the
 *                    docs page's "The markup" section is generated from them
 *                    (`npm run build:blocks`), the render test compiles them,
 *                    and the screenshots and behaviour checks render them.
 *
 * block.php returns:
 *
 *   title   the block's name, as in the docs index
 *   page    true when it is a whole page: one h1 and one main landmark
 *   view    the view the controller returns, e.g. 'auth.sign-in'
 *   files   the views shown on the docs page, in order (default: `view`);
 *           an entry with a slash is a file in the block's folder shown at
 *           that path, e.g. 'config/commands.php'
 *   with    other blocks whose views these views use: a page drawn in an
 *           app shell names the shell, the shell names the command palette
 *           and the notification bell. Their views resolve after the
 *           block's own, and their routes, config and `share` are added,
 *           all transitively (default: none)
 *   share   variables every view sees, as a host's View::share or view
 *           composer hands them to its layout: the signed-in person, the
 *           unread count (default: none)
 *   routes  name => 'METHOD uri' (GET when no method) for every route() the
 *           views call, as the docs page's routes file declares them;
 *           registered as routes that answer nothing, so route() resolves
 *   states  name => [data, errors, bags, old, session]: the variables the
 *           controller passes, the validation errors (and those in named
 *           error bags, bag => errors), the old input and the flashed
 *           session values for one state of the screen; and optionally
 *           view (another view, e.g. a second page of the same block),
 *           route (the page's route name, or [name, parameters], so
 *           request()->routeIs() answers as there; default the block's
 *           `route`, else none), cookies (the request's, name => value), share (merged over the
 *           block's) and steps (what the screenshot does first, each on the
 *           first visible match: ['click', selector], ['fill', selector,
 *           text], ['press', key] — opening the overlay a state is about)
 *   shot    the state photographed for the docs (default: the first)
 *   extra   more states photographed, desktop width only, as
 *           block-<slug>-<state>.png (default: none)
 *   phone   whether a phone-width image is taken too (default: `page`)
 *   phoneExtra  more states photographed at phone width only, as
 *           block-<slug>-<state>-phone.png (default: none)
 *   width   the desktop image's window width (default: 1024)
 *
 * config/<name>.php in a block's folder is config('<name>'), as in a host's
 * config directory.
 *
 * scripts/blocks/_host/views holds what every block assumes the host already
 * has: the base layout component docs/README.md shows, here reduced to its
 * slot, because each harness writes its own document around a block.
 *
 * Rendering needs a booted Laravel (testbench): the test case, or
 * scripts/blocks.php for the screenshots and the behaviour suite.
 */
final class Blocks
{
    public const DIR = __DIR__.'/../scripts/blocks';

    public const DOCS = __DIR__.'/../docs/components';

    /** @return array<string, array> slug => manifest, in folder order */
    public static function all(): array
    {
        $blocks = [];

        foreach (glob(self::DIR.'/*/block.php') as $path) {
            $slug = basename(dirname($path));
            $blocks[$slug] = self::manifest($slug);
        }

        ksort($blocks);

        return $blocks;
    }

    public static function manifest(string $slug): array
    {
        $manifest = require self::DIR."/{$slug}/block.php";

        $manifest += ['page' => false, 'routes' => [], 'states' => ['default' => []], 'with' => [], 'share' => []];
        $manifest['files'] ??= [$manifest['view']];
        $manifest['shot'] ??= array_key_first($manifest['states']);
        $manifest['phone'] ??= $manifest['page'];
        $manifest['extra'] ??= [];
        $manifest['phoneExtra'] ??= [];
        $manifest['width'] ??= 1024;
        $manifest['slug'] = $slug;

        return $manifest;
    }

    /**
     * The block and every block it uses, nearest first: the order their
     * views resolve in, so a block's own view of a name wins.
     *
     * @return list<string>
     */
    public static function chain(string $slug): array
    {
        $chain = [];
        $queue = [$slug];

        while ($queue) {
            $next = array_shift($queue);
            if (in_array($next, $chain, true)) {
                continue;
            }
            if (! is_file(self::DIR."/{$next}/block.php")) {
                throw new \InvalidArgumentException("{$slug} uses a block that does not exist: {$next}");
            }
            $chain[] = $next;
            array_push($queue, ...self::manifest($next)['with']);
        }

        return $chain;
    }

    /** The view's file, from its dotted name, or a file of the block's named by its path. */
    public static function file(string $slug, string $view): string
    {
        return str_contains($view, '/')
            ? self::DIR."/{$slug}/{$view}"
            : self::DIR."/{$slug}/views/".str_replace('.', '/', $view).'.blade.php';
    }

    /** Where the docs page says a host keeps the view (or the file). */
    public static function hostPath(string $view): string
    {
        return str_contains($view, '/') ? $view : 'resources/views/'.str_replace('.', '/', $view).'.blade.php';
    }

    /** The keys the last render shared, so the next one can clear them. */
    private static array $shared = [];

    /** The docs page of a block. */
    public static function page(string $slug): string
    {
        return self::DOCS."/block-{$slug}.md";
    }

    /**
     * Render one state of a block, the way a host's controller would return
     * its view: named routes, the shared $errors bag, old input and flashed
     * values in a real session, and the view's own variables.
     */
    public static function render(string $slug, ?string $state = null): string
    {
        $manifest = self::manifest($slug);
        $state ??= $manifest['shot'];
        $given = $manifest['states'][$state] ?? throw new \InvalidArgumentException("{$slug} has no state {$state}");

        $app = app();
        $chain = self::chain($slug);
        $used = array_map(fn ($s) => self::manifest($s), $chain);

        // The block's views first, so `auth.sign-in` and its components resolve
        // to its own folder, then those of the blocks it uses; flushed,
        // because the finder caches by name and two blocks may use the same
        // one.
        $finder = $app['view']->getFinder();
        // _host stands in for what every block assumes the host already has:
        // the base layout component.
        $finder->setPaths([
            ...array_values(array_filter(array_map(fn ($s) => self::DIR."/{$s}/views", $chain), 'is_dir')),
            self::DIR.'/_host/views',
            ...array_diff($finder->getPaths(), glob(self::DIR.'/*/views')),
        ]);
        $finder->flush();

        // A block's config/<name>.php is config('<name>'); the nearer block wins.
        foreach (array_reverse($chain) as $s) {
            foreach (glob(self::DIR."/{$s}/config/*.php") as $file) {
                $app['config']->set(basename($file, '.php'), require $file);
            }
        }

        $routes = array_merge(...array_reverse(array_column($used, 'routes')));
        foreach ($routes as $name => $route) {
            [$method, $uri] = str_contains($route, ' ') ? explode(' ', $route, 2) : ['GET', $route];
            Route::match([$method], $uri, fn () => '')->name($name);
        }
        $app['router']->getRoutes()->refreshNameLookups();
        $app['url']->setRoutes($app['router']->getRoutes());

        // The page the state is on, so request()->routeIs() and
        // request()->route('project') answer as they would there: a fresh
        // request for every render, matched to its route when one is named.
        $page = $given['route'] ?? $manifest['route'] ?? null;
        $request = Request::create($page === null ? 'http://localhost/' : route(...(array) $page));
        if ($page !== null) {
            $matched = $app['router']->getRoutes()->match($request);
            $request->setRouteResolver(fn () => $matched);
        }
        $app->instance('request', $request);
        $app['url']->setRequest($request);

        $session = $app['session']->driver();
        $session->flush();
        $session->start();
        $session->put('_old_input', $given['old'] ?? []);
        foreach ($given['session'] ?? [] as $key => $value) {
            $session->put($key, $value);
        }
        $app['request']->setLaravelSession($session);
        $app['request']->cookies->replace($given['cookies'] ?? []);

        // What a host's view composer hands the layout. Shared data outlives
        // a render, so what the last block shared is cleared first.
        $share = array_merge(...array_reverse(array_column($used, 'share')), ...[$given['share'] ?? []]);
        foreach (self::$shared as $key) {
            $app['view']->share($key, null);
        }
        foreach ($share as $key => $value) {
            $app['view']->share($key, $value);
        }
        self::$shared = array_keys($share);

        $errors = (new ViewErrorBag)->put('default', new MessageBag($given['errors'] ?? []));
        foreach ($given['bags'] ?? [] as $bag => $messages) {
            $errors->put($bag, new MessageBag($messages));
        }
        $app['view']->share('errors', $errors);

        return $app['view']->make($given['view'] ?? $manifest['view'], $given['data'] ?? [])->render();
    }

    /** The body of the docs page's "The markup" section, from the views. */
    public static function markup(string $slug): string
    {
        $manifest = self::manifest($slug);
        $parts = [];

        foreach ($manifest['files'] as $view) {
            $source = rtrim(file_get_contents(self::file($slug, $view)));
            $language = str_contains($view, '/') ? pathinfo($view, PATHINFO_EXTENSION) : 'blade';
            $parts[] = '`'.self::hostPath($view)."`\n\n```{$language}\n{$source}\n```";
        }

        return implode("\n\n", $parts);
    }

    public const MARKUP_HEADING = '## The markup';

    /**
     * The docs page with its markup section rewritten from the views, or
     * null when the page has no such section to write into.
     */
    public static function synced(string $slug): ?string
    {
        $page = file_get_contents(self::page($slug));
        $start = strpos($page, self::MARKUP_HEADING."\n");

        if ($start === false) {
            return null;
        }

        $bodyStart = $start + strlen(self::MARKUP_HEADING) + 1;
        $end = self::nextHeading($page, $bodyStart);

        return substr($page, 0, $bodyStart)."\n".self::markup($slug)."\n\n".substr($page, $end);
    }

    /** Where the next H2 after $from begins, skipping fenced code. */
    private static function nextHeading(string $page, int $from): int
    {
        $offset = $from;
        $fenced = false;

        foreach (explode("\n", substr($page, $from)) as $line) {
            if (str_starts_with($line, '```')) {
                $fenced = ! $fenced;
            } elseif (! $fenced && str_starts_with($line, '## ')) {
                return $offset;
            }
            $offset += strlen($line) + 1;
        }

        return strlen($page);
    }

    /** @return list<string> every ds:: component a block's views use */
    public static function components(string $slug): array
    {
        $used = [];

        foreach (glob(self::DIR."/{$slug}/views/{,*/,*/*/,*/*/*/}*.blade.php", GLOB_BRACE) as $path) {
            preg_match_all('/<x-ds::([a-z][a-z0-9-]*)/', file_get_contents($path), $matches);
            array_push($used, ...$matches[1]);
        }

        $used = array_values(array_unique($used));
        sort($used);

        return $used;
    }
}
