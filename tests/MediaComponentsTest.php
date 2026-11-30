<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;

/**
 * Batch 22's server-side contracts: what photo-grid, lightbox, link-preview,
 * audio-player and dictation-button render before any script, on the parsed
 * element. Their behaviour is driven in scripts/test-behaviour.mjs.
 */
final class MediaComponentsTest extends TestCase
{
    private function xpath(string $html): \DOMXPath
    {
        $document = new \DOMDocument();
        libxml_use_internal_errors(true);
        $document->loadHTML('<!doctype html><meta charset="utf-8">'.$html);
        libxml_clear_errors();

        return new \DOMXPath($document);
    }

    private function first(string $html, string $query): \DOMElement
    {
        $node = $this->xpath($html)->query($query)->item(0);
        $this->assertInstanceOf(\DOMElement::class, $node, "nothing matches {$query}");

        return $node;
    }

    private function grid(array $photos, string $props = ''): string
    {
        return Blade::render('<x-ds::photo-grid :photos="$photos" '.$props.' />', ['photos' => $photos]);
    }

    #[Test]
    public function a_photo_with_no_alt_throws_while_debugging(): void
    {
        config()->set('app.debug', true);

        try {
            $this->grid([['src' => '/a.jpg', 'alt' => 'A'], ['src' => '/b.jpg']]);
            $this->fail('no exception');
        } catch (\Throwable $e) {
            for ($cause = $e; $cause->getPrevious(); $cause = $cause->getPrevious());
            $this->assertInstanceOf(\InvalidArgumentException::class, $cause);
            $this->assertStringContainsString('photo 2 (/b.jpg) has no `alt`', $cause->getMessage());
        }
    }

    #[Test]
    public function in_production_it_is_logged_and_the_tile_named_by_its_position(): void
    {
        config()->set('app.debug', false);
        Log::shouldReceive('warning')->once()->with('blade-ui: ds::photo-grid photo 2 (/b.jpg) has no alt');

        $html = $this->grid([['src' => '/a.jpg', 'alt' => 'A'], ['src' => '/b.jpg'], ['src' => '/c.jpg', 'decorative' => true, 'caption' => 'Roof']]);
        $links = $this->xpath($html)->query('//li/a');

        $this->assertFalse($links->item(0)->hasAttribute('aria-label'));
        $this->assertSame('Photo 2 of 3', $links->item(1)->getAttribute('aria-label'));
        $this->assertSame('Roof', $links->item(2)->getAttribute('aria-label'));
        $this->assertSame('', $this->xpath($html)->query('//li/a/img')->item(2)->getAttribute('alt'));
    }

    #[Test]
    public function past_max_the_last_tile_says_how_many_more_and_the_rest_wait_hidden_for_the_lightbox(): void
    {
        $photos = array_map(fn ($n) => ['src' => "/{$n}.jpg", 'alt' => "Photo {$n}"], range(1, 6));

        $plain = $this->xpath($this->grid($photos, ':max="4" moreHref="/album"'));
        $this->assertSame(4, $plain->query('//li')->length);
        $this->assertSame('/album', $plain->query('//li[4]/a')->item(0)->getAttribute('href'));
        $this->assertStringContainsString(', and 2 more', $plain->query('//li[4]/a')->item(0)->textContent);

        $html = $this->grid($photos, ':max="4" :lightbox="true"');
        $boxed = $this->xpath($html);
        $this->assertSame(6, $boxed->query('//li')->length);
        $this->assertSame(2, $boxed->query('//li[@hidden]/a[@tabindex="-1"]')->length);
        $this->assertSame(6, $boxed->query('//a[@x-ds-lightbox]')->length);
        $this->assertSame('/4.jpg', $boxed->query('//li[4]/a')->item(0)->getAttribute('href'));
        $name = $boxed->query('//a[@x-ds-lightbox]')->item(0)->getAttribute('x-ds-lightbox');
        $this->assertSame($name, $this->first($html, '//*[@data-ds-lightbox]')->getAttribute('data-ds-lightbox'));
        $this->assertSame(1, $boxed->query('//*[@data-ds-lightbox-strip]')->length);
    }

    #[Test]
    public function the_lightbox_is_a_closed_dialog_named_for_its_first_photo(): void
    {
        $html = Blade::render('<x-ds::lightbox name="trip" label="Image :n of :total" />');
        $panel = $this->first($html, '//*[@data-ds-lightbox-panel]');

        $this->assertSame('dialog', $panel->getAttribute('role'));
        $this->assertSame('true', $panel->getAttribute('aria-modal'));
        $this->assertSame('Image 1 of 1', $panel->getAttribute('aria-label'));
        $this->assertStringContainsString('dsLightbox', $this->first($html, '//*[@data-ds-lightbox="trip"]')->getAttribute('x-data'));
        $this->assertTrue($this->first($html, '//*[@data-ds-lightbox-layer]')->hasAttribute('x-cloak'));
    }

    #[Test]
    public function only_http_and_https_become_links(): void
    {
        foreach (['javascript:alert(1)', ' JavaScript:alert(1)', "java\tscript:alert(1)", 'data:text/html,hi', 'vbscript:x', '/relative'] as $url) {
            $html = Blade::render('<x-ds::link-preview :url="$url" title="T" />', ['url' => $url]);
            $this->assertSame(0, $this->xpath($html)->query('//a')->length, $url);
            $this->assertStringNotContainsString('href', $html, $url);
        }

        $html = Blade::render('<x-ds::link-preview url="https://www.Example.com/x?y=1" title="T" description="D" image="javascript:alert(2)" />');
        $link = $this->first($html, '//a');
        $this->assertSame('https://www.Example.com/x?y=1', $link->getAttribute('href'));
        $this->assertSame('noopener noreferrer', $link->getAttribute('rel'));
        $this->assertSame('_blank', $link->getAttribute('target'));
        $this->assertStringNotContainsString('alert(2)', $html);

        $name = array_map(
            fn ($id) => trim($this->first($html, "//*[@id='{$id}']")->textContent),
            explode(' ', $link->getAttribute('aria-labelledby')),
        );
        $this->assertSame(['T', 'example.com', ', opens in a new tab'], $name);
        $this->assertSame('D', trim($this->first($html, "//*[@id='{$link->getAttribute('aria-describedby')}']")->textContent));
    }

    #[Test]
    public function a_failed_preview_is_the_domain_as_a_link_and_a_same_tab_one_says_nothing_of_tabs(): void
    {
        $failed = Blade::render('<x-ds::link-preview url="https://example.com/gone" :failed="true" />');
        $this->assertSame('example.com', trim($this->first($failed, '//a//span[@class="truncate"]')->textContent));

        $same = Blade::render('<x-ds::link-preview url="https://example.com" title="T" target="_self" />');
        $this->assertFalse($this->first($same, '//a')->hasAttribute('target'));
        $this->assertStringNotContainsString('new tab', $same);
    }

    #[Test]
    public function the_scrubber_says_the_time_in_words_from_php(): void
    {
        $html = Blade::render('<x-ds::audio-player src="/a.ogg" :duration="3725" title="Call" />');

        $this->assertSame('0 seconds of 1 hour 2 minutes 5 seconds', $this->first($html, '//*[@data-ds-audio-seek]')->getAttribute('aria-valuetext'));
        $this->assertSame("\u{2212}1:02:05", trim($this->first($html, '//*[@data-ds-audio-remaining]')->textContent));
        $this->assertTrue($this->first($html, '//audio')->hasAttribute('controls'));
        $this->assertSame('Call', $this->first($html, '//*[@role="group"]')->getAttribute('aria-label'));
    }

    #[Test]
    public function cues_render_as_text_with_a_start_and_rows_without_one_are_dropped(): void
    {
        $html = Blade::render('<x-ds::audio-player src="/a.ogg" :cues="$cues" />', ['cues' => [
            ['start' => 0, 'end' => 4.5, 'text' => 'Hi.', 'speaker' => 'Maya'],
            (object) ['start' => 64, 'text' => 'Bye.'],
            ['text' => 'no start'],
        ]]);
        $xpath = $this->xpath($html);
        $cues = $xpath->query('//*[@data-ds-audio-cue]');

        $this->assertSame(2, $cues->length);
        $this->assertSame('4.5', $cues->item(0)->getAttribute('data-end'));
        $this->assertFalse($cues->item(1)->hasAttribute('data-end'));
        $this->assertSame('Play from 1 minute 4 seconds', $xpath->query('.//button', $cues->item(1))->item(0)->getAttribute('aria-label'));
    }

    #[Test]
    public function the_dictation_button_renders_hidden_until_the_script_finds_recognition(): void
    {
        $html = Blade::render('<x-ds::dictation-button for="notes" lang="en-GB" />');
        $root = $this->first($html, '//*[@data-ds-dictation]');

        $this->assertTrue($root->hasAttribute('hidden'));
        $this->assertStringContainsString('dsDictation', $root->getAttribute('x-data'));
        $this->assertStringContainsString('"for":"notes"', $root->getAttribute('x-data'));
        $button = $this->first($html, '//button');
        $this->assertSame('false', $button->getAttribute('aria-pressed'));
        $this->assertSame('Dictate', $button->getAttribute('aria-label'));
        $this->assertSame(1, $this->xpath($html)->query('//*[@role="status"]')->length);
    }
}
