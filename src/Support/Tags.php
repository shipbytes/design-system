<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

/**
 * What a ds::tag-input posted, as one list of tags.
 *
 * With the script, each tag posts as `{name}[]`. Without it there are no
 * chips to add, so the text field posts what was typed as `{name}_text`,
 * separated by commas (or the component's own separator characters). This
 * joins the two, splits the text, trims each tag, drops the empty ones and
 * the repeats, and keeps the order they came in:
 *
 *   $tags = Tags::from($request->input('emails'), $request->input('emails_text'));
 */
final class Tags
{
    /**
     * @param  mixed  $tags  the `{name}[]` list, or null
     * @param  mixed  $text  the `{name}_text` string, or null
     * @param  list<string>  $separators  the characters that split the text
     * @return list<string>
     */
    public static function from(mixed $tags, mixed $text = null, array $separators = [',']): array
    {
        $all = array_map('strval', array_filter((array) ($tags ?? []), 'is_scalar'));

        if (is_string($text) && $text !== '') {
            $characters = array_values(array_filter($separators, fn ($s) => is_string($s) && mb_strlen($s) === 1));
            $pattern = '/['.preg_quote(implode('', $characters ?: [',']), '/')."\n\r]/u";
            $all = [...$all, ...preg_split($pattern, $text)];
        }

        $seen = [];
        foreach ($all as $tag) {
            $tag = trim($tag);
            if ($tag !== '' && ! in_array($tag, $seen, true)) {
                $seen[] = $tag;
            }
        }

        return $seen;
    }
}
