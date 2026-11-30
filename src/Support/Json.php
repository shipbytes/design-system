<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

use stdClass;

/**
 * ds::json-viewer's document: decoded, normalised to the shape json_decode
 * gives (objects as stdClass, arrays as lists), and drawn as nested native
 * details, so opening and closing needs no script.
 *
 * Written as a string here rather than by a recursive Blade partial: a
 * document of two thousand nodes is two thousand includes, and under
 * Livewire every @if in them would gain a pair of marker comments. The
 * classes come from resources/views/partials/json.php, where a consumer's
 * Tailwind sees them. Every key and value is escaped. JsonTest holds it.
 *
 * Large documents are drawn breadth first against a node budget: the top of
 * the document is always there, and a node whose children would pass the
 * budget is drawn closed, marked data-ds-json-stub, with its children not in
 * the page at all.
 */
final class Json
{
    /** @var array<string, string>|null */
    private static ?array $recipe = null;

    /** @return array<string, string> */
    public static function recipe(): array
    {
        return self::$recipe ??= require __DIR__.'/../../resources/views/partials/json.php';
    }

    /**
     * A JSON string, decoded: the value and null, or null and why not.
     *
     * @return array{0: mixed, 1: ?string}
     */
    public static function decode(string $json): array
    {
        try {
            return [json_decode($json, false, 512, JSON_THROW_ON_ERROR), null];
        } catch (\JsonException $e) {
            return [null, $e->getMessage()];
        }
    }

    /**
     * Any PHP value as JSON would carry it: an associative array or an object
     * becomes an object (JsonSerializable and Arrayable included, as
     * json_encode sees them), a list an array.
     */
    public static function normalise(mixed $data, bool $sortKeys = false): mixed
    {
        if (! ($data instanceof stdClass) || $sortKeys) {
            $json = json_encode($data, JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            $data = json_decode($json === false ? 'null' : $json, false, 512);
        }

        return $sortKeys ? self::sorted($data) : $data;
    }

    /** The document as text: what "Copy" puts on the clipboard. */
    public static function text(mixed $value): string
    {
        return (string) json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /**
     * The document's nodes as list items, for a ul.
     *
     * @param  array{expand: int|true, truncate: ?int, maxItems: ?int, maxNodes: int, linkify: bool, rootName: ?string}  $o
     */
    public static function render(mixed $value, array $o): string
    {
        $nodes = [['key' => $o['rootName'], 'keys' => [], 'value' => $value, 'depth' => 0, 'children' => null]];
        $used = 1;
        $queue = [0];

        // Breadth first: a level is drawn whole before anything below it.
        for ($head = 0; $head < count($queue); $head++) {
            $id = $queue[$head];
            $entries = self::entries($nodes[$id]['value']);
            if ($used + count($entries) > $o['maxNodes']) {
                break;
            }
            $used += count($entries);
            $nodes[$id]['children'] = [];
            foreach ($entries as [$key, $child]) {
                $nodes[] = ['key' => $key, 'keys' => [...$nodes[$id]['keys'], $key], 'value' => $child, 'depth' => $nodes[$id]['depth'] + 1, 'children' => null];
                $nodes[$id]['children'][] = array_key_last($nodes);
                if (self::container($child)) {
                    $queue[] = array_key_last($nodes);
                }
            }
        }

        return self::node($nodes, 0, $o);
    }

    /** How many items or keys: "12 items", "1 key". */
    public static function count(mixed $value): string
    {
        $n = count(self::entries($value));
        $word = $value instanceof stdClass ? ($n === 1 ? 'key' : 'keys') : ($n === 1 ? 'item' : 'items');

        return number_format($n).' '.$word;
    }

    /** @param  list<array{key: string|int|null, keys: list<string|int>, value: mixed, depth: int, children: ?list<int>}>  $nodes */
    private static function node(array $nodes, int $id, array $o): string
    {
        $r = self::recipe();
        $node = $nodes[$id];
        $value = $node['value'];
        $path = ' data-ds-json-path="'.e(json_encode($node['keys'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)).'"';
        $key = self::key($node['key']);

        if (! self::container($value)) {
            $string = is_string($value) ? $value : null;
            $long = $string !== null && $o['truncate'] !== null && mb_strlen($string) > $o['truncate'];

            if (! $long) {
                return '<li class="relative" data-ds-json-node><div class="'.$r['row'].' '.$r['leaf'].'" data-ds-json-row'.$path.'>'
                    .$key.self::scalar($value, $o['linkify']).'</div></li>';
            }

            $short = mb_substr($string, 0, $o['truncate']);

            return '<li class="relative" data-ds-json-node><details class="'.$r['details'].'" data-ds-json-more'.$path.'>'
                .'<summary class="'.$r['row'].' '.$r['summary'].'" data-ds-json-row>'.$key
                .'<span class="'.$r['string'].' '.$r['whenClosed'].'">'.e(substr(self::quote($short), 0, -1)).'…"</span>'
                .'<span class="'.$r['more'].' '.$r['whenClosed'].'">Show more</span>'
                .'<span class="'.$r['more'].' '.$r['whenOpen'].'">Show less</span>'
                .'</summary><span class="'.$r['full'].'">'.self::scalar($string, $o['linkify'], bare: true).'</span></details></li>';
        }

        $array = ! ($value instanceof stdClass);
        [$opening, $closing] = $array ? ['[', ']'] : ['{', '}'];
        $open = $node['children'] !== null && ($o['expand'] === true || $node['depth'] < $o['expand']);

        $summary = '<summary class="'.$r['row'].' '.$r['summary'].'" data-ds-json-row>'.$key
            .'<span class="'.$r['punctuation'].'" aria-hidden="true">'.$opening.'<span class="'.$r['whenClosed'].'">…'.$closing.'</span></span>'
            .'<span class="sr-only">'.($node['key'] !== null ? ', ' : '').($array ? 'array' : 'object').', </span>'
            .'<span class="'.$r['count'].'">'.self::count($value).'</span></summary>';

        if ($node['children'] === null) {
            return '<li class="relative" data-ds-json-node><details class="'.$r['details'].'" data-ds-json-stub'.$path.'>'.$summary
                .'<span class="'.$r['stub'].'">Not shown: past this viewer\'s limit of '.number_format($o['maxNodes']).' nodes.</span></details></li>';
        }

        $children = $node['children'];
        $rest = $o['maxItems'] !== null && count($children) > $o['maxItems'] ? array_splice($children, $o['maxItems']) : [];

        $items = implode('', array_map(fn (int $child) => self::node($nodes, $child, $o), $children));
        if ($rest !== []) {
            $items .= '<li data-ds-json-node><details class="'.$r['details'].'" data-ds-json-rest>'
                .'<summary class="'.$r['row'].' '.$r['summary'].'" data-ds-json-row><span class="'.$r['more'].'">Show '.number_format(count($rest)).' more</span></summary>'
                .'<ul role="list">'.implode('', array_map(fn (int $child) => self::node($nodes, $child, $o), $rest)).'</ul></details></li>';
        }

        return '<li class="relative" data-ds-json-node><details class="'.$r['details'].'"'.($open ? ' open' : '').$path.'>'.$summary
            .'<ul role="list" class="'.$r['children'].'">'.$items.'</ul>'
            .'<span class="'.$r['close'].'" aria-hidden="true">'.$closing.'</span></details></li>';
    }

    private static function key(string|int|null $key): string
    {
        if ($key === null) {
            return '';
        }

        $r = self::recipe();
        $shown = $key === '' ? '""' : (string) $key;

        return '<span class="'.$r['key'].'">'.e($shown).'</span><span class="'.$r['punctuation'].'">: </span>';
    }

    private static function scalar(mixed $value, bool $linkify, bool $bare = false): string
    {
        $r = self::recipe();

        return match (true) {
            $value === null => '<span class="'.$r['null'].'">null</span>',
            is_bool($value) => '<span class="'.$r['boolean'].'">'.($value ? 'true' : 'false').'</span>',
            is_int($value), is_float($value) => '<span class="'.$r['number'].'">'.e((string) json_encode($value, JSON_PRESERVE_ZERO_FRACTION)).'</span>',
            $bare => self::string($value, $linkify),
            default => '<span class="'.$r['string'].'">'.self::string($value, $linkify).'</span>',
        };
    }

    /** A string as JSON writes it, quotes and escapes, with links if asked for. */
    private static function string(string $value, bool $linkify): string
    {
        $quoted = self::quote($value);
        if (! $linkify) {
            return e($quoted);
        }

        $parts = preg_split('~(https?://[^\s"\\\\<>]+)~i', $quoted, -1, PREG_SPLIT_DELIM_CAPTURE);
        $html = '';
        foreach ($parts as $i => $part) {
            $html .= $i % 2 === 1
                ? '<a href="'.e($part).'" rel="noopener noreferrer" target="_blank" class="'.self::recipe()['link'].'">'.e($part).'</a>'
                : e($part);
        }

        return $html;
    }

    /** JSON's own quoting, with the slashes and the text left readable. */
    private static function quote(string $value): string
    {
        return (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private static function container(mixed $value): bool
    {
        return is_array($value) || $value instanceof stdClass;
    }

    /**
     * Key and value pairs: an object's keys as strings, which a PHP array
     * would turn back into ints ("3" is a key, not an index), an array's
     * indices as ints.
     *
     * @return list<array{0: string|int, 1: mixed}>
     */
    private static function entries(mixed $value): array
    {
        $out = [];
        if ($value instanceof stdClass) {
            foreach (get_object_vars($value) as $k => $v) {
                $out[] = [(string) $k, $v];
            }
        } elseif (is_array($value)) {
            foreach (array_values($value) as $i => $v) {
                $out[] = [$i, $v];
            }
        }

        return $out;
    }

    private static function sorted(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::sorted(...), $value);
        }
        if (! ($value instanceof stdClass)) {
            return $value;
        }

        $vars = get_object_vars($value);
        ksort($vars, SORT_STRING);

        $out = new stdClass;
        foreach ($vars as $k => $v) {
            $out->{$k} = self::sorted($v);
        }

        return $out;
    }
}
