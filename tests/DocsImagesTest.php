<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase as Base;

/**
 * The documentation's block images stay under a size a docs page can load.
 *
 * block-every-input.png reached 1.2 MB and block-metrics-dashboard-phone.png
 * 1.1 MB before batch 30A, with nothing reading either. build-docs.mjs writes
 * a phone shot taller than 2,400 CSS pixels at 1x and refuses an image over
 * the budget; this holds the committed files to the same number
 * (BLOCK_IMAGE_BUDGET there).
 */
final class DocsImagesTest extends Base
{
    private const BUDGET = 1.25 * 1024 * 1024;

    #[Test]
    public function every_block_image_is_under_the_budget(): void
    {
        $images = glob(__DIR__.'/../docs/images/block-*.png') ?: [];
        $this->assertNotEmpty($images);

        $over = [];
        foreach ($images as $image) {
            $size = filesize($image);
            if ($size > self::BUDGET) {
                $over[] = basename($image).' is '.round($size / 1024).' kB';
            }
        }

        $this->assertSame([], $over, 'over the block image budget of '.round(self::BUDGET / 1024).' kB');
    }
}
