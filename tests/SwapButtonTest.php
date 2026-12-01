<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;

/**
 * The swap button's server state is `active` (owner decision 8): `swapped`
 * is the slot only, and an attribute of that name says where it went.
 */
final class SwapButtonTest extends TestCase
{
    #[Test]
    public function active_draws_the_swapped_face_and_presses_a_toggle_before_any_script(): void
    {
        $html = Blade::render('<x-ds::swap-button :active="true" :revert="0">Follow<x-slot:swapped>Following</x-slot:swapped></x-ds::swap-button>');

        $this->assertMatchesRegularExpression('/<button[^>]*data-ds-swapped=""/', $html);
        $this->assertMatchesRegularExpression('/<button[^>]*aria-pressed="true"/', $html);
        $this->assertStringContainsString('&quot;swapped&quot;:true', $html);
        $this->assertStringNotContainsString(' active=', $html);
    }

    #[Test]
    public function at_rest_by_default(): void
    {
        $html = Blade::render('<x-ds::swap-button :revert="0">Follow<x-slot:swapped>Following</x-slot:swapped></x-ds::swap-button>');

        $this->assertMatchesRegularExpression('/<button[^>]*aria-pressed="false"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<button[^>]*data-ds-swapped=""/', $html);
    }

    #[Test]
    public function a_swapped_attribute_points_at_active(): void
    {
        $this->expectExceptionMessage('the server state is `active` now');
        Blade::render('<x-ds::swap-button :swapped="true">Follow<x-slot:swapped>Following</x-slot:swapped></x-ds::swap-button>');
    }
}
