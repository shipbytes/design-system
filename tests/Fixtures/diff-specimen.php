<?php

// Shows how a specimen renders now against specimens-before-30d.html.gz.
//   php tests/Fixtures/diff-specimen.php tooltip/all

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

Orchestra\Testbench\Foundation\Application::create(
    basePath: __DIR__.'/../../vendor/orchestra/testbench-core/laravel',
    options: ['extra' => ['providers' => [
        BladeUI\Icons\BladeIconsServiceProvider::class,
        BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
        Shipbytes\BladeUi\BladeUiServiceProvider::class,
    ]]],
);

$before = Shipbytes\BladeUi\Tests\SpecimensUnchangedTest::split(gzdecode(file_get_contents(__DIR__.'/specimens-before-30d.html.gz')));
$all = Shipbytes\BladeUi\Tests\Specimens::all();
$split = fn ($h) => explode("\n", preg_replace('/>\s*</', ">\n<", $h));
foreach (array_slice($argv, 1) as $key) {
    $a = $split($before[$key]);
    $b = $split(Shipbytes\BladeUi\Tests\SpecimensUnchangedTest::render($all[$key])."\n");
    echo "=== {$key}\n";
    foreach (array_diff($a, $b) as $line) echo '- '.substr($line, 0, 300)."\n";
    foreach (array_diff($b, $a) as $line) echo '+ '.substr($line, 0, 300)."\n";
}
