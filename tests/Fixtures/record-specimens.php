<?php

// Rewrites tests/Fixtures/specimens-before-30d.html.gz.
//
//   php tests/Fixtures/record-specimens.php            every current specimen
//   php tests/Fixtures/record-specimens.php tooltip/all  only these keys
//   php tests/Fixtures/record-specimens.php --30c tooltip/all
//       the same keys in batch 30C's specimens-before-30c.html.gz
//
// Only for a DELIBERATE change of output, listed in the PR.

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

$app = Orchestra\Testbench\Foundation\Application::create(
    basePath: __DIR__.'/../../vendor/orchestra/testbench-core/laravel',
    options: ['extra' => ['providers' => [
        BladeUI\Icons\BladeIconsServiceProvider::class,
        BladeUI\Heroicons\BladeHeroiconsServiceProvider::class,
        Shipbytes\BladeUi\BladeUiServiceProvider::class,
    ]]],
);

$keys = array_slice($argv, 1);
$fixture = __DIR__.'/specimens-before-30d.html.gz';
if (($keys[0] ?? null) === '--30c') {
    $fixture = __DIR__.'/specimens-before-30c.html.gz';
    array_shift($keys);
}
$all = Shipbytes\BladeUi\Tests\Specimens::all();
$before = is_file($fixture) && $keys !== []
    ? Shipbytes\BladeUi\Tests\SpecimensUnchangedTest::split(gzdecode(file_get_contents($fixture)))
    : array_fill_keys(array_keys($all), null);

$out = '';
foreach (array_keys($before) as $key) {
    $html = ($keys === [] || in_array($key, $keys, true))
        ? Shipbytes\BladeUi\Tests\SpecimensUnchangedTest::render($all[$key])."\n"
        : $before[$key];
    $out .= "<!-- {$key} -->\n".$html;
}

file_put_contents($fixture, gzencode($out, 9));
echo count($before)." specimens written\n";
