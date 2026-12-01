<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

use Illuminate\Support\Carbon;

/**
 * A moment as a time element shows it: the words a reader sees, the value a
 * machine reads, and, for a relative time, the full one to hover. Written
 * for ds::timeline-item and read from here by every component that shows
 * when something happened (agent-handoff, provider-status), so "3 minutes
 * ago" means the same thing everywhere.
 */
final class Moment
{
    /**
     * A date object or an ISO 8601 string is a moment and is formatted here;
     * anything else is the host's own words, shown as written, a moment only
     * when `$datetime` says which. Null for nothing to show.
     *
     *   $format  "relative" ("3 hours ago", the full date as its title), a
     *            PHP date format, or null for the locale's medium date and
     *            time (a date alone for a Y-m-d string)
     *
     * @return array{datetime: ?string, text: string, title: ?string}|null
     */
    public static function of(mixed $time, mixed $datetime = null, mixed $format = null): ?array
    {
        $moment = null;
        if ($time instanceof \DateTimeInterface) {
            $moment = Carbon::instance($time);
        } elseif (is_string($time) && preg_match('/^\d{4}-\d{2}-\d{2}(?:[T ]\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?(?:Z|[+-]\d{2}:?\d{2})?)?$/', trim($time))) {
            $moment = Carbon::parse(trim($time));
        }

        if ($moment) {
            $dateOnly = is_string($time) && strlen(trim($time)) === 10;
            $full = $dateOnly ? $moment->isoFormat('LL') : $moment->isoFormat('LLL');

            return [
                'datetime' => $dateOnly ? $moment->format('Y-m-d') : $moment->toAtomString(),
                'text' => match (true) {
                    $format === 'relative' => $moment->diffForHumans(),
                    is_string($format) && $format !== '' => $moment->translatedFormat($format),
                    default => $full,
                },
                // A relative time goes stale on a page left open; the full
                // one is a hover away.
                'title' => $format === 'relative' ? $full : null,
            ];
        }

        if ($time !== null && ! is_array($time) && trim((string) $time) !== '') {
            return [
                'datetime' => $datetime instanceof \DateTimeInterface ? Carbon::instance($datetime)->toAtomString() : ($datetime !== null ? (string) $datetime : null),
                'text' => trim((string) $time),
                'title' => null,
            ];
        }

        return null;
    }
}
