<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

/**
 * The one status set the agent components share, and what each status looks
 * like and is called: ds::reasoning, ds::agent-status, ds::tool-call,
 * ds::agent-plan and ds::agent-timeline all read it from here, so a step a
 * plan calls "failed" is drawn and worded the way a tool call says it.
 *
 * Tones are names, never classes: a class written in src/ is invisible to a
 * consumer's Tailwind, which scans resources/views. The views turn a tone into
 * classes from literal lists of their own (partials/agent-mark.blade.php).
 *
 * Never colour alone: every status has an icon and a word, and every view
 * that draws the icon writes the word, visibly or for a screen reader.
 */
final class AgentState
{
    public const STATUSES = ['pending', 'running', 'done', 'failed', 'cancelled', 'waiting'];

    /**
     * icon: a Heroicon, drawn solid where the state is settled and outline
     * where it is not; running draws a spinner over its icon instead.
     * tone: as badge and timeline-item take it.
     * word: what a screen reader hears before the label, in English; every
     * component takes a `statusText` array to replace any of them.
     */
    private const MAP = [
        'pending' => ['icon' => 'ellipsis-horizontal-circle', 'variant' => 'outline', 'tone' => 'neutral', 'word' => 'Pending'],
        'running' => ['icon' => 'arrow-path', 'variant' => 'outline', 'tone' => 'accent', 'word' => 'In progress'],
        'done' => ['icon' => 'check-circle', 'variant' => 'solid', 'tone' => 'success', 'word' => 'Done'],
        'failed' => ['icon' => 'x-circle', 'variant' => 'solid', 'tone' => 'danger', 'word' => 'Failed'],
        'cancelled' => ['icon' => 'no-symbol', 'variant' => 'outline', 'tone' => 'neutral', 'word' => 'Cancelled'],
        'waiting' => ['icon' => 'hand-raised', 'variant' => 'solid', 'tone' => 'warning', 'word' => 'Waiting for you'],
    ];

    /**
     * A status as given, made one of the set. It is data the host reads from
     * a run, so an unknown one is pending (drawn, never thrown), and the
     * common spellings a framework uses for the same thing are taken.
     */
    public static function normalise(mixed $status): string
    {
        if ($status instanceof \BackedEnum) {
            $status = $status->value;
        } elseif ($status instanceof \UnitEnum) {
            $status = $status->name;
        }

        $status = strtolower(trim((string) $status));

        return match ($status) {
            'running', 'in_progress', 'in-progress', 'active', 'started', 'streaming' => 'running',
            'done', 'complete', 'completed', 'success', 'succeeded', 'finished' => 'done',
            'failed', 'error', 'errored' => 'failed',
            'cancelled', 'canceled', 'stopped', 'skipped' => 'cancelled',
            'waiting', 'requires_action', 'needs_approval', 'approval' => 'waiting',
            default => 'pending',
        };
    }

    /** Still to finish: pending, running or waiting. */
    public static function live(string $status): bool
    {
        return in_array(self::normalise($status), ['pending', 'running', 'waiting'], true);
    }

    public static function icon(string $status): string
    {
        return self::MAP[self::normalise($status)]['icon'];
    }

    public static function variant(string $status): string
    {
        return self::MAP[self::normalise($status)]['variant'];
    }

    public static function tone(string $status): string
    {
        return self::MAP[self::normalise($status)]['tone'];
    }

    /**
     * The status in words. `$words` is a component's `statusText` prop: an
     * array keyed by status, any of which replaces the English.
     *
     * @param  array<string, string>|null  $words
     */
    public static function word(string $status, ?array $words = null): string
    {
        $status = self::normalise($status);
        $given = $words[$status] ?? null;

        return is_string($given) && trim($given) !== '' ? $given : self::MAP[$status]['word'];
    }

    /**
     * Seconds as words: "12 seconds", "1 minute 4 seconds", "2 hours 5
     * minutes". `$short` is the compact form a summary line has room for:
     * "12s", "1m 4s", "2h 5m". Under ten seconds keeps one decimal ("0.4s",
     * "1.5 seconds"), because a tool call is often that quick. Null for no
     * duration, or one that is not a number of seconds.
     */
    public static function duration(mixed $seconds, bool $short = false): ?string
    {
        if (! is_numeric($seconds) || (float) $seconds < 0) {
            return null;
        }

        $seconds = (float) $seconds;

        if ($seconds < 10 && round($seconds, 1) != round($seconds)) {
            $n = rtrim(rtrim(number_format(round($seconds, 1), 1, '.', ''), '0'), '.');

            return $short ? "{$n}s" : "{$n} seconds";
        }

        $total = (int) round($seconds);
        $h = intdiv($total, 3600);
        $m = intdiv($total % 3600, 60);
        $s = $total % 60;

        // Past an hour the seconds are noise.
        $parts = array_filter([
            'h' => $h,
            'm' => $m,
            's' => $h > 0 ? 0 : $s,
        ]);

        if ($parts === []) {
            return $short ? '0s' : '0 seconds';
        }

        $names = ['h' => 'hour', 'm' => 'minute', 's' => 'second'];

        return implode(' ', array_map(
            fn ($unit, $n) => $short ? "{$n}{$unit}" : "{$n} {$names[$unit]}".($n === 1 ? '' : 's'),
            array_keys($parts),
            $parts,
        ));
    }

    /** Seconds as an ISO 8601 duration, for a time element's datetime: PT1M4S. */
    public static function isoDuration(mixed $seconds): ?string
    {
        if (! is_numeric($seconds) || (float) $seconds < 0) {
            return null;
        }

        $seconds = (float) $seconds;
        $whole = (int) floor($seconds);
        $h = intdiv($whole, 3600);
        $m = intdiv($whole % 3600, 60);
        $s = $seconds - $h * 3600 - $m * 60;
        $s = rtrim(rtrim(number_format($s, 3, '.', ''), '0'), '.');

        return 'PT'.($h ? "{$h}H" : '').($m ? "{$m}M" : '').($s !== '0' || (! $h && ! $m) ? "{$s}S" : '');
    }

    /**
     * Words with a count in them, singular and plural split by a bar: "Used
     * :count tool|Used :count tools". One form serves both.
     */
    public static function count(string $words, int $n): string
    {
        $forms = explode('|', $words);
        $form = $n === 1 ? $forms[0] : $forms[count($forms) - 1];

        return str_replace(':count', (string) $n, $form);
    }
}
