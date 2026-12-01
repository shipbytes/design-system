<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase as PlainTestCase;

/**
 * No element prints a class of its own AND the whole attribute bag.
 *
 * `<td @class([...]) {{ $attributes }}>` writes two class attributes when the
 * consumer passes a class, and the browser keeps the first and drops the
 * second without a word: table-cell could not be made sticky or padded until
 * batch 28 found it from a block. The repair is the bag without its class
 * (`->except('class')`, joining the passed class into @class) or Laravel's
 * `->class()` / `->merge()`, which join the two themselves.
 *
 * Read from the view source, every opening tag that has `@class(` or a
 * literal `class="` and prints `$attributes` with none of those. `@php`
 * blocks and Blade comments are skipped (a regex in one is not a tag), and so
 * are component tags, whose attributes Blade merges.
 */
final class DuplicateClassTest extends PlainTestCase
{
    private const VIEWS = __DIR__.'/../resources/views';

    #[Test]
    public function no_view_prints_its_own_class_beside_the_whole_attribute_bag(): void
    {
        $found = [];

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::VIEWS));
        foreach ($files as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            foreach (self::offenders((string) file_get_contents($file->getPathname())) as $line) {
                $found[] = substr($file->getPathname(), strlen(self::VIEWS) + 1).":{$line}";
            }
        }

        sort($found);

        $this->assertSame([], $found, "A class attribute printed twice: the browser drops the second.\n"
            ."Use \$attributes->except('class') with the passed class joined into @class, or ->class() / ->merge():\n  "
            .implode("\n  ", $found));
    }

    #[Test]
    public function the_reader_finds_the_table_cell_bug_batch_28_fixed(): void
    {
        // The cell as it was, and as it is: the check is only worth its pass
        // if it fails the original.
        $before = <<<'BLADE'
            @props(['align' => 'left'])
            <td @class([
                'px-4 py-3',
                'text-left' => $align === 'left',
            ]) {{ $attributes }}>
                {{ $slot }}
            </td>
            BLADE;

        $after = <<<'BLADE'
            <td @class([
                'px-4 py-3',
                (string) $attributes->get('class') => $attributes->has('class'),
            ]) {{ $attributes->except('class') }}>{{ $slot }}</td>
            BLADE;

        $this->assertSame([2], self::offenders($before));
        $this->assertSame([], self::offenders($after));
        $this->assertSame([1], self::offenders('<div class="p-4" {{ $attributes }}>'));
        $this->assertSame([], self::offenders('<div {{ $attributes->class(["p-4"]) }}>'));
        $this->assertSame([], self::offenders('<div class="p-4" {{ $attributes->except(["class", "id"]) }}>'));
        $this->assertSame([1], self::offenders('<div class="p-4" {{ $attributes->except("id") }}>'));
        $this->assertSame([], self::offenders("@php preg_match('/<a class=\"x\" {{ \$attributes }}/', \$s); @endphp"));
        $this->assertSame([], self::offenders('<x-ds::icon class="size-4" {{ $attributes }} />'));
    }

    /** @return list<int> the lines of the opening tags that print a class twice */
    private static function offenders(string $source): array
    {
        // Blank out what is not markup, keeping the line count.
        $blank = fn (array $m): string => str_repeat("\n", substr_count($m[0], "\n"));
        $source = preg_replace_callback('/@php.*?@endphp/s', $blank, $source);
        $source = preg_replace_callback('/\{\{--.*?--\}\}/s', $blank, $source);

        $lines = [];
        $length = strlen($source);

        preg_match_all('/<[a-zA-Z][\w:.-]*/', $source, $starts, PREG_OFFSET_CAPTURE);

        foreach ($starts[0] as [$name, $offset]) {
            if (str_starts_with($name, '<x-')) {
                continue;
            }

            // The end of the tag: the first `>` outside quotes and brackets,
            // since @class([...]) and {{ }} both hold arrows and comparisons.
            $depth = 0;
            $quote = null;
            for ($i = $offset + strlen($name); $i < $length; $i++) {
                $c = $source[$i];
                if ($quote !== null) {
                    $quote = $c === $quote ? null : $quote;
                } elseif ($c === '"' || $c === "'") {
                    $quote = $c;
                } elseif (str_contains('([{', $c)) {
                    $depth++;
                } elseif (str_contains(')]}', $c)) {
                    $depth--;
                } elseif ($c === '>' && $depth <= 0) {
                    break;
                }
            }
            $tag = substr($source, $offset, $i - $offset + 1);

            if (! str_contains($tag, '@class(') && ! preg_match('/(?<![:\w-])class="/', $tag)) {
                continue;
            }

            preg_match_all('/\{\{\s*\$attributes((?:->\w+\([^}]*\))*)\s*\}\}/', $tag, $bags);
            foreach ($bags[1] as $chain) {
                if (preg_match('/except\([^)]*class|->class\(|->merge\(|->only\(/', $chain)) {
                    continue;
                }
                $lines[] = substr_count($source, "\n", 0, $offset) + 1;
                break;
            }
        }

        return $lines;
    }
}
