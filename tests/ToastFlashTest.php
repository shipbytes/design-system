<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::toast-region `flash`: a message flashed to the page load. */
final class ToastFlashTest extends TestCase
{
    #[Test]
    public function no_flash_prints_the_region_as_it_was(): void
    {
        $this->assertSame(
            Blade::render('<x-ds::toast-region />'),
            Blade::render('<x-ds::toast-region :flash="null" />'),
        );
        $this->assertSame(
            Blade::render('<x-ds::toast-region />'),
            Blade::render('<x-ds::toast-region flash="" />'),
        );
    }

    #[Test]
    public function a_flash_arrives_after_the_region_inside_a_template(): void
    {
        $html = Blade::render('<x-ds::toast-region flash="Preferences saved." flashTitle="Saved" flashTone="accent" />');

        $this->assertStringContainsString('data-ds-toast-flash', $html);
        $this->assertStringContainsString('x-init="setTimeout(() => dsFlash = true, 200)"', $html);
        $this->assertMatchesRegularExpression('/<template x-if="dsFlash">.*Saved.*Preferences saved\..*<\/template>/s', $html);
        $this->assertStringContainsString('dsFlash = false', $html);
    }

    #[Test]
    public function the_flashed_message_is_escaped(): void
    {
        $html = Blade::render('<x-ds::toast-region flash="<b>x</b>" />');

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }
}
