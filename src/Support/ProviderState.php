<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

/**
 * Whether an AI provider or model is up, the set ds::provider-status and its
 * items share: what each status is called, drawn with and toned, and the one
 * line that sums several up.
 *
 * Tones are the system's five names, never classes (a class written in src/
 * is invisible to a consumer's Tailwind): the views turn them into classes
 * from literal lists. Never colour alone: every status has an icon and a
 * word, and every view writes the word.
 */
final class ProviderState
{
    public const STATUSES = ['operational', 'degraded', 'down', 'maintenance', 'unknown'];

    private const MAP = [
        'operational' => ['icon' => 'check-circle', 'variant' => 'solid', 'tone' => 'success', 'word' => 'Operational'],
        'degraded' => ['icon' => 'exclamation-triangle', 'variant' => 'solid', 'tone' => 'warning', 'word' => 'Degraded'],
        'down' => ['icon' => 'x-circle', 'variant' => 'solid', 'tone' => 'danger', 'word' => 'Down'],
        'maintenance' => ['icon' => 'wrench-screwdriver', 'variant' => 'solid', 'tone' => 'accent', 'word' => 'Maintenance'],
        'unknown' => ['icon' => 'question-mark-circle', 'variant' => 'outline', 'tone' => 'neutral', 'word' => 'Unknown'],
    ];

    /** Worst first: the summary takes the first of these any row has. */
    private const SEVERITY = ['down', 'degraded', 'maintenance', 'unknown', 'operational'];

    /**
     * A status as given, made one of the set. Data from a health check, so
     * an unknown spelling is `unknown`, drawn rather than thrown, and the
     * words status pages use for the same things are taken.
     */
    public static function normalise(mixed $status): string
    {
        if ($status instanceof \BackedEnum) {
            $status = $status->value;
        } elseif ($status instanceof \UnitEnum) {
            $status = $status->name;
        } elseif (is_bool($status)) {
            return $status ? 'operational' : 'down';
        }

        return match (strtolower(trim((string) $status))) {
            'operational', 'up', 'ok', 'healthy', 'online', 'available', 'none' => 'operational',
            'degraded', 'degraded_performance', 'partial_outage', 'partial', 'slow', 'minor' => 'degraded',
            'down', 'outage', 'major_outage', 'offline', 'unavailable', 'major', 'critical' => 'down',
            'maintenance', 'under_maintenance', 'scheduled' => 'maintenance',
            default => 'unknown',
        };
    }

    public static function icon(mixed $status): string
    {
        return self::MAP[self::normalise($status)]['icon'];
    }

    public static function variant(mixed $status): string
    {
        return self::MAP[self::normalise($status)]['variant'];
    }

    public static function tone(mixed $status): string
    {
        return self::MAP[self::normalise($status)]['tone'];
    }

    /** @param  array<string, string>|null  $words  a `statusText` prop: [status => words] */
    public static function word(mixed $status, ?array $words = null): string
    {
        $status = self::normalise($status);
        $given = $words[$status] ?? null;

        return is_string($given) && trim($given) !== '' ? $given : self::MAP[$status]['word'];
    }

    /**
     * Several statuses summed up: the worst of them (the state the summary
     * is drawn in), the line a reader sees ("All systems operational", "1
     * down, 2 degraded"), and the overall state alone in words, which is
     * what a live region says, so it speaks when that changes and not when
     * a count does.
     *
     * @param  iterable<mixed>  $statuses
     * @param  array<string, string>  $text  `all`, `none`, and per status a "one|many" form with :count
     * @return array{state: string, text: string, overall: string, counts: array<string, int>}
     */
    public static function summary(iterable $statuses, array $text = []): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($statuses as $status) {
            $counts[self::normalise($status)]++;
        }
        $total = array_sum($counts);

        $text += [
            'all' => 'All systems operational',
            'none' => 'No status yet',
            'down' => ':count down',
            'degraded' => ':count degraded',
            'maintenance' => ':count in maintenance',
            'unknown' => ':count unknown',
            'overall.down' => 'Outage',
            'overall.degraded' => 'Degraded performance',
            'overall.maintenance' => 'Maintenance under way',
            'overall.unknown' => 'Status unknown',
        ];

        if ($total === 0) {
            return ['state' => 'unknown', 'text' => $text['none'], 'overall' => $text['none'], 'counts' => $counts];
        }

        $state = 'operational';
        foreach (self::SEVERITY as $candidate) {
            if ($counts[$candidate] > 0) {
                $state = $candidate;
                break;
            }
        }

        if ($state === 'operational') {
            return ['state' => $state, 'text' => $text['all'], 'overall' => $text['all'], 'counts' => $counts];
        }

        $parts = [];
        foreach (['down', 'degraded', 'maintenance', 'unknown'] as $status) {
            if ($counts[$status] > 0) {
                $parts[] = AgentState::count($text[$status], $counts[$status]);
            }
        }

        return ['state' => $state, 'text' => implode(', ', $parts), 'overall' => $text['overall.'.$state], 'counts' => $counts];
    }
}
