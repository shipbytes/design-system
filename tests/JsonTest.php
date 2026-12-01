<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;
use Shipbytes\BladeUi\Support\Json;

/**
 * ds::json-viewer's server side: what is escaped, what a path holds, and
 * where the node budget cuts. The keys and copying are in test-behaviour.mjs.
 */
final class JsonTest extends TestCase
{
    private function viewer(string $props, array $data = []): \DOMXPath
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<!doctype html><meta charset="utf-8">'.Blade::render('<x-ds::json-viewer '.$props.' />', $data));
        libxml_clear_errors();

        return new \DOMXPath($document);
    }

    #[Test]
    public function keys_and_values_are_escaped(): void
    {
        $html = Blade::render('<x-ds::json-viewer :data="[\'<i>k</i>\' => \'<script>x</script>\']" />');

        $this->assertStringNotContainsString('<script>x', $html);
        $this->assertStringNotContainsString('<i>k', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    #[Test]
    public function a_numeric_string_key_stays_a_string_in_its_path(): void
    {
        $x = $this->viewer(':json="$j"', ['j' => '{"3": 1, "list": [true]}']);
        $paths = array_map(fn ($n) => $n->getAttribute('data-ds-json-path'), iterator_to_array($x->query('//*[@data-ds-json-path]')));

        $this->assertContains('["3"]', $paths);
        $this->assertContains('["list",0]', $paths);
    }

    #[Test]
    public function invalid_json_says_so_and_shows_the_text(): void
    {
        $html = Blade::render('<x-ds::json-viewer json="{nope" />');

        $this->assertStringContainsString('Not valid JSON', $html);
        $this->assertStringContainsString('{nope', $html);
    }

    #[Test]
    public function past_the_budget_containers_are_stubs_with_nothing_inside(): void
    {
        $x = $this->viewer(':maxNodes="4" :data="[\'a\' => [1, 2], \'b\' => [\'c\' => [3, 4]]]"');

        $stubs = $x->query('//details[@data-ds-json-stub]');
        $this->assertGreaterThan(0, $stubs->length);
        foreach ($stubs as $stub) {
            $this->assertSame(1, $x->query('.//*[@data-ds-json-row]', $stub)->length);
        }
    }

    #[Test]
    public function normalise_sorts_keys_when_asked_and_text_is_the_document(): void
    {
        $value = Json::normalise(['b' => 1, 'a' => ['d' => 1, 'c' => 2]], true);

        $this->assertSame('{"a":{"c":2,"d":1},"b":1}', json_encode($value));
        $this->assertSame(['b' => 1], json_decode(Json::text(Json::normalise(['b' => 1])), true));
    }

    #[Test]
    public function both_data_and_json_is_refused(): void
    {
        $this->expectExceptionMessageMatches('/not both/');
        Blade::render('<x-ds::json-viewer :data="[1]" json="[1]" />');
    }
}
