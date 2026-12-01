<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase as Base;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * The package is Blade only, and its docs and manifests say so by naming no
 * other UI framework (batch 32).
 *
 * Earlier pages described packages for other frameworks as unmaintained or
 * never to be built; the owner's decision is that they are simply not named.
 * A project not on Blade is pointed at @shipbytes/design-tokens in words that
 * name no framework. This reads the files the docs site and the registries
 * publish, so a sentence that drifts back fails here rather than on the site.
 */
final class BladeOnlyDocsTest extends Base
{
    /** Files and folders read, relative to the repository root. */
    private const SCANNED = [
        'README.md', 'CLAUDE.md', 'CHANGELOG.md', 'RELEASE.md',
        'package.json', 'composer.json', 'icons/icons.json',
        'docs', 'specs',
    ];

    private const TEXT = ['md', 'json', 'svg', 'txt'];

    /**
     * Lower-case "react" is an ordinary verb, so it counts only as a package
     * path (`@scope/react`, `react/…`); the capitalised word and the other
     * names count however they are cased.
     */
    private const NAMES = '~\bReact\b|[@/]react\b|\breact/|(?i:\b(?:vue|svelte|angular|inertia|preact|nuxt|next\.js|solidjs)\b)~';

    /**
     * path => the exact strings allowed in it: a functional identifier the
     * build needs (an upstream package or path), never prose. Empty: none
     * had to be kept when batch 32 removed the mentions.
     */
    private const ALLOWED = [];

    #[Test]
    public function no_published_text_names_another_ui_framework(): void
    {
        $files = self::files();
        $this->assertContains('README.md', $files);
        $this->assertContains('docs/getting-started.md', $files);
        $this->assertContains('specs/README.md', $files);

        $found = [];
        foreach ($files as $file) {
            $lines = file(self::root().'/'.$file, FILE_IGNORE_NEW_LINES) ?: [];
            foreach ($lines as $i => $line) {
                $line = str_replace(self::ALLOWED[$file] ?? [], '', $line);
                if (preg_match(self::NAMES, $line, $m)) {
                    $found[] = $file.':'.($i + 1).' names "'.$m[0].'"';
                }
            }
        }

        $this->assertSame([], $found, 'the package is Blade only: write "any other stack" or "a project not on Blade" instead');
    }

    #[Test]
    public function the_pattern_catches_the_names_and_not_ordinary_words(): void
    {
        foreach (['Inertia + React', 'a Vue app', '@shipbytes/react', '@heroicons/vue', 'Svelte', 'Angular', 'Next.js'] as $named) {
            $this->assertMatchesRegularExpression(self::NAMES, $named);
        }
        foreach (['reactive state', 'the list does not react to', 'interactive', 'variant="solid"', 'revue', 'any other stack'] as $plain) {
            $this->assertDoesNotMatchRegularExpression(self::NAMES, $plain);
        }
    }

    /** @return list<string> */
    private static function files(): array
    {
        $root = self::root();
        $files = [];
        foreach (self::SCANNED as $entry) {
            $path = $root.'/'.$entry;
            if (is_file($path)) {
                $files[] = $entry;

                continue;
            }
            if (! is_dir($path)) {
                continue;
            }
            $walk = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($walk as $item) {
                if ($item->isFile() && in_array(strtolower($item->getExtension()), self::TEXT, true)) {
                    $files[] = substr($item->getPathname(), strlen($root) + 1);
                }
            }
        }
        sort($files);

        return $files;
    }

    private static function root(): string
    {
        return dirname(__DIR__);
    }
}
