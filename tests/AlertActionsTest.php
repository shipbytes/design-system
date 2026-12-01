<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/** ds::alert `actions`: a row under the message. */
final class AlertActionsTest extends TestCase
{
    #[Test]
    public function the_actions_sit_under_the_message_in_the_text_column(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-ds::alert tone="danger" title="Payment failed">
                Card declined.
                <x-slot:actions><a href="/card">Update card</a></x-slot:actions>
            </x-ds::alert>
            BLADE);

        $this->assertMatchesRegularExpression(
            '/Card declined\.\s*<\/div>\s*<div class="mt-3 flex flex-wrap items-center gap-2">\s*<a href="\/card">Update card<\/a>\s*<\/div>\s*<\/div>/',
            $html,
        );
    }

    #[Test]
    public function without_them_nothing_is_printed(): void
    {
        $html = Blade::render('<x-ds::alert>Saved.</x-ds::alert>');

        $this->assertStringNotContainsString('mt-3 flex', $html);
    }
}
