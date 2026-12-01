<?php

// Lists the English literals still written straight into the views that
// batch 30D did not move to lang/en (StrayLiteralsTest counts them).
//   php tests/Fixtures/stray-literals.php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';

$all = Shipbytes\BladeUi\Tests\StrayLiteralsTest::remaining();
echo implode("\n", $all), "\n", count($all), " literals in ", count(array_unique(array_map(fn ($l) => strstr($l, ':', true), $all))), " views\n";
