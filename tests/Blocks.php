<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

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
 *   files   the views shown on the docs page, in order (default: `view`)
 *   routes  name => 'METHOD uri' (GET when no method) for every route() the
 *           views call, as the docs page's routes file declares them;
 *           registered as routes that answer nothing, so route() resolves
 *   states  name => [data, errors, bags, old, session]: the variables the
 *           controller passes, the validation errors (and those in named
 *           error bags, bag => errors), the old input and the flashed
 *           session values for one state of the screen
 *   shot    the state photographed for the docs (default: the first)
 *   extra   more states photographed, desktop width only, as
 *           block-<slug>-<state>.png (default: none)
 *   phone   whether a phone-width image is taken too (default: `page`)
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

        $manifest += ['page' => false, 'routes' => [], 'states' => ['default' => []]];
        $manifest['files'] ??= [$manifest['view']];
        $manifest['shot'] ??= array_key_first($manifest['states']);
        $manifest['phone'] ??= $manifest['page'];
        $manifest['extra'] ??= [];
        $manifest['slug'] = $slug;

        return $manifest;
    }

    /** The view's file, from its dotted name. */
    public static function file(string $slug, string $view): string
    {
        return self::DIR."/{$slug}/views/".str_replace('.', '/', $view).'.blade.php';
    }

    /** Where the docs page says a host keeps the view. */
    public static function hostPath(string $view): string
    {
        return 'resources/views/'.str_replace('.', '/', $view).'.blade.php';
    }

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

        // The block's views first, so `auth.sign-in` and its components resolve
        // to its own folder; flushed, because the finder caches by name and
        // two blocks may use the same one.
        $finder = $app['view']->getFinder();
        // _host stands in for what every block assumes the host already has:
        // the base layout component.
        $finder->setPaths([
            self::DIR."/{$slug}/views",
            self::DIR.'/_host/views',
            ...array_diff($finder->getPaths(), glob(self::DIR.'/*/views')),
        ]);
        $finder->flush();

        foreach ($manifest['routes'] as $name => $route) {
            [$method, $uri] = str_contains($route, ' ') ? explode(' ', $route, 2) : ['GET', $route];
            Route::match([$method], $uri, fn () => '')->name($name);
        }
        $app['router']->getRoutes()->refreshNameLookups();
        $app['url']->setRoutes($app['router']->getRoutes());

        $session = $app['session']->driver();
        $session->flush();
        $session->start();
        $session->put('_old_input', $given['old'] ?? []);
        foreach ($given['session'] ?? [] as $key => $value) {
            $session->put($key, $value);
        }
        $app['request']->setLaravelSession($session);

        $errors = (new ViewErrorBag)->put('default', new MessageBag($given['errors'] ?? []));
        foreach ($given['bags'] ?? [] as $bag => $messages) {
            $errors->put($bag, new MessageBag($messages));
        }
        $app['view']->share('errors', $errors);

        return $app['view']->make($manifest['view'], $given['data'] ?? [])->render();
    }

    /** The body of the docs page's "The markup" section, from the views. */
    public static function markup(string $slug): string
    {
        $manifest = self::manifest($slug);
        $parts = [];

        foreach ($manifest['files'] as $view) {
            $source = rtrim(file_get_contents(self::file($slug, $view)));
            $parts[] = '`'.self::hostPath($view)."`\n\n```blade\n{$source}\n```";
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
