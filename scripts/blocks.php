<?php

/**
 * The blocks, for the scripts that are not PHPUnit.
 *
 *   php scripts/blocks.php render   every state of every block, as JSON:
 *                                   { slug: { title, page, shot, phone,
 *                                     extra, phoneExtra, width,
 *                                     states: { state: html },
 *                                     steps: { state: [step…] } } }
 *   php scripts/blocks.php sync     rewrite each block's docs page's
 *                                   "The markup" section from its views
 *                                   (npm run build:blocks)
 *
 * Boots Laravel through testbench exactly as render.php does. See
 * tests/Blocks.php for what a block is. Dev-only; ships nowhere.
 */

declare(strict_types=1);

use Shipbytes\BladeUi\Tests\Blocks;

$root = dirname(__DIR__);

require $root.'/vendor/autoload.php';

$command = $argv[1] ?? null;

if ($command === 'sync') {
    $changed = 0;

    foreach (Blocks::all() as $slug => $manifest) {
        $synced = Blocks::synced($slug);

        if ($synced === null) {
            fwrite(STDERR, "docs/components/block-{$slug}.md has no \"".Blocks::MARKUP_HEADING."\" section\n");
            exit(1);
        }

        if ($synced !== file_get_contents(Blocks::page($slug))) {
            file_put_contents(Blocks::page($slug), $synced);
            echo "  wrote docs/components/block-{$slug}.md\n";
            $changed++;
        }
    }

    echo $changed ? '' : "  every block's docs page already shows its views\n";
    exit(0);
}

if ($command !== 'render') {
    fwrite(STDERR, "usage: php scripts/blocks.php render|sync\n");
    exit(1);
}

$app = Orchestra\Testbench\Foundation\Application::create(
    basePath: $root.'/vendor/orchestra/testbench-core/laravel',
    options: ['extra' => ['providers' => [
        BladeUI\Icons\BladeIconsServiceProvider::class,
        BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
        Shipbytes\BladeUi\BladeUiServiceProvider::class,
    ]]],
);

$out = [];

foreach (Blocks::all() as $slug => $manifest) {
    $states = [];
    $steps = [];

    foreach ($manifest['states'] as $state => $given) {
        $states[$state] = Blocks::render($slug, $state);
        $steps[$state] = $given['steps'] ?? [];
    }

    $out[$slug] = [
        'title' => $manifest['title'],
        'page' => $manifest['page'],
        'shot' => $manifest['shot'],
        'phone' => $manifest['phone'],
        'extra' => $manifest['extra'],
        'phoneExtra' => $manifest['phoneExtra'],
        'width' => $manifest['width'],
        'states' => $states,
        'steps' => $steps,
    ];
}

echo json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
