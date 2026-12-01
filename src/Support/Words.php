<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

/**
 * A group of the package's words that a component hands over whole (a
 * calendar's, a tag field's announcements), in the current locale, with
 * English for any line the locale leaves out.
 *
 *   Words::of('forms.calendar')   // ['previous' => 'Mois précédent', …]
 *
 * `__('ds::forms.calendar')` alone returns the locale's array as written, so
 * a translation that covers some of the lines would hand the script a group
 * with keys missing. This fills them from the package's English, in the
 * English order, so English output is exactly the array it always was.
 */
final class Words
{
    /** @return array<array-key, mixed> */
    public static function of(string $key): array
    {
        $english = (array) trans("ds::{$key}", [], 'en');
        $here = trans("ds::{$key}");

        return is_array($here) ? array_replace_recursive($english, $here) : $english;
    }
}
