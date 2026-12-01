<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;

/**
 * English words written straight into a view or the script, rather than
 * through the language files (lang/en, `__('ds::…')`).
 *
 * Batch 30D moved every word the script speaks and the form controls' words
 * into lang/en/script.php and forms.php. Those views and the script are held
 * to zero here. The other components' fixed words are not moved yet: they
 * are counted, and the count may only go down (a ratchet), so a new literal
 * cannot slip in while the rest wait. The full list:
 *
 *   php tests/Fixtures/stray-literals.php
 *
 * A heuristic, read from the source text: a capitalised word or phrase in a
 * PHP string, between tags, or in a naming attribute (aria-label, title,
 * placeholder, alt). Comments are skipped, and so is what ALLOWED lists:
 * key names, format codes and the like, which are not words for a reader.
 */
final class StrayLiteralsTest extends TestCase
{
    /** The views batch 30D translated: no stray word allowed. */
    public const TRANSLATED = [
        'input', 'time-picker', 'tag-input', 'number-field', 'slider', 'phone-input', 'shortcut-input',
        'mention-input', 'combobox', 'select', 'copy-button', 'confirm-button', 'hold-button', 'filter-bar',
        'filter-chip', 'theme-switcher', 'password-strength', 'calendar', 'date-picker', 'file-upload',
        'file-upload-item', 'save-bar', 'avatar-upload', 'color-picker', 'rating', 'money-input', 'otp-input',
        'inline-edit', 'audio-player', 'dictation-button', 'lightbox', 'pull-refresh', 'expandable-text', 'code-block',
    ];

    /** Every other view's literals, counted when this test last moved. It may only go down. */
    public const REMAINING = 198;

    /** Not words for a reader: key names, formats, technical values. */
    private const ALLOWED = [
        'Enter', 'Escape', 'Tab', 'Backspace', 'Delete', 'Home', 'End', 'PageUp', 'PageDown', 'Space',
        'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight', 'Shift', 'Control', 'Alt', 'Meta',
        'Y-m-d', 'H:i', 'GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEX', 'RGB', 'HSL', 'AA', 'AAA', 'R', 'G', 'B', 'H', 'S', 'L', 'A',
        'JSON', 'PHP', 'HTML', 'CSS', 'SVG', 'URL', 'ID', 'MB', 'GBP', 'USD', 'EUR',
        // DOM names: a drag's 'Files' type, offsetWidth and offsetHeight.
        'Files', 'Width', 'Height',
        // The keys' own names, as printed on a keyboard and as shared/
        // shortcut.js and Support/Shortcut speak them ("Command", "Option",
        // "Ctrl", "Esc", "Plus"). Left in English in 2.0 on purpose: they
        // name the key caps. Listed under "Left for after 2.0".
        'Command', 'Option', 'Ctrl', 'Esc', 'Plus',
    ];

    #[Test]
    public function the_translated_views_and_the_script_have_no_stray_words(): void
    {
        $found = [];
        foreach (self::TRANSLATED as $name) {
            foreach (self::inView((string) file_get_contents(self::viewPath($name))) as $literal) {
                $found[] = "{$name}: {$literal}";
            }
        }
        foreach (glob(__DIR__.'/../resources/js/{,behaviours/,shared/}*.js', GLOB_BRACE) as $file) {
            foreach (self::inScript((string) file_get_contents($file)) as $literal) {
                $found[] = basename($file).": {$literal}";
            }
        }

        $this->assertSame([], $found, "An English word outside the language files:\n  ".implode("\n  ", $found));
    }

    #[Test]
    public function the_other_views_do_not_gain_a_stray_word(): void
    {
        $count = count(self::remaining());

        $this->assertLessThanOrEqual(self::REMAINING, $count, "The other views hold {$count} English literals, more than the "
            .self::REMAINING." recorded: put the new word in lang/en (or, if it was moved, lower REMAINING). List: php tests/Fixtures/stray-literals.php");
    }

    #[Test]
    public function the_reader_finds_the_kinds_of_literal_it_is_for(): void
    {
        $this->assertSame(["'Show password'"], self::inView("@props(['revealLabel' => 'Show password'])"));
        $this->assertSame(['>Clear<'], self::inView('<button type="button">Clear</button>'));
        $this->assertSame(['aria-label="Crop area"'], self::inView('<div aria-label="Crop area"></div>'));
        $this->assertSame([], self::inView("{{-- 'Show password' --}} <b>{{ __('ds::forms.clear') }}</b> @if (\$key === 'Enter')"));
        $this->assertSame(["'Show more'"], self::inScript("const more = options.more ?? 'Show more';\n// 'In a comment'"));
        $this->assertSame([], self::inScript("console.error('blade-ui: Something went wrong');\nthrow new Error(`Not here`);"));
    }

    /** @return list<string> every other view's literals, "view: literal" */
    public static function remaining(): array
    {
        $out = [];
        foreach (glob(__DIR__.'/../resources/views/components/*.blade.php') as $file) {
            $name = basename($file, '.blade.php');
            if (in_array($name, self::TRANSLATED, true)) {
                continue;
            }
            foreach (self::inView((string) file_get_contents($file)) as $literal) {
                $out[] = "{$name}: {$literal}";
            }
        }

        return $out;
    }

    private static function viewPath(string $name): string
    {
        return __DIR__."/../resources/views/components/{$name}.blade.php";
    }

    /** @return list<string> */
    public static function inView(string $source): array
    {
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', $source);
        $source = preg_replace('#/\*.*?\*/#s', '', $source);
        $source = preg_replace('#(?<![:"\'])//[^\n]*#', '', $source);
        // Translated already, and what is inside is a key.
        $source = preg_replace('/__\(\s*\'[^\']*\'/', '__(', $source);
        // Exceptions are for the developer, in English by design.
        $source = preg_replace('/new\s+\\\\?(?:[\w\\\\]*)Exception\((?:[^;]|;(?!\s*$))*?\);/ms', '', $source);

        $out = [];
        $phrase = "[A-Z][a-z]+(?:[ ,:-]+[A-Za-z:’]+)*[.…?!]?";
        preg_match_all("/'({$phrase})'/", $source, $m);
        foreach ($m[1] as $word) {
            $out[] = "'{$word}'";
        }
        preg_match_all('/>\s*([A-Z][a-z]+(?:\s+[A-Za-z’\']+)*[.…?!]?)\s*</', $source, $m);
        foreach ($m[1] as $word) {
            $out[] = ">{$word}<";
        }
        preg_match_all('/\b(aria-label|title|placeholder|alt)="([A-Z][^"{]*)"/', $source, $m, PREG_SET_ORDER);
        foreach ($m as [, $attribute, $word]) {
            $out[] = "{$attribute}=\"{$word}\"";
        }

        return array_values(array_filter($out, fn ($literal) => ! in_array(trim($literal, "'<>"), self::ALLOWED, true)
            && ! preg_match('/^(?:\'|>)[A-Z][a-z]+[A-Z]/', $literal)));
    }

    /** @return list<string> */
    public static function inScript(string $source): array
    {
        $source = preg_replace('#/\*.*?\*/#s', '', $source);
        $source = preg_replace('#(?<![:"\'\\\\])//[^\n]*#', '', $source);
        // For the developer, in English by design.
        $source = preg_replace('/console\.\w+\((?:[^()]|\([^()]*\))*\)/', '', $source);
        $source = preg_replace('/new Error\((?:[^()]|\([^()]*\))*\)/', '', $source);

        preg_match_all("/(['`])([A-Z][a-z]+(?: [a-z][A-Za-z]*)*[.…?!]?)\\1/", $source, $m);

        return array_map(fn ($word) => "'{$word}'", array_values(array_diff($m[2], self::ALLOWED)));
    }
}
