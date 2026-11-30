<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Support;

use InvalidArgumentException;

/**
 * The structure of a ds::table with `tree`, written into rows that are
 * already rendered: the treegrid's counterpart of Support\Tree.
 *
 * The rows are flat, in display order, each saying only its own level and
 * whether it opens. A row cannot know while it renders how many siblings it
 * has or whether a row above it is closed; the table can, once its slot is
 * in hand. So every row renders one of one, and the table rewrites the lot:
 * aria-setsize and aria-posinset among its siblings, `data-ds-row-hidden`
 * under any closed ancestor, and the one tab stop on the first row showing.
 *
 * The rows write their attributes together and in this order, which is what
 * lets the table find them: see table-row.blade.php. TreeGridTest holds it.
 */
final class TreeGrid
{
    private const ROW = '/<tr data-ds-treegrid-row="([^"]*)" aria-level="(\d+)" aria-setsize="1" aria-posinset="1"(?: aria-expanded="(true|false)")?(?: data-ds-parent="([^"]*)")? tabindex="-1"/';

    public static function rows(string $html): string
    {
        preg_match_all(self::ROW, $html, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $rows = [];
        $ancestors = [];
        $groups = [];

        foreach ($found as $i => $m) {
            $id = html_entity_decode($m[1][0], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $level = (int) $m[2][0];
            $expanded = isset($m[3]) && $m[3][0] !== '' ? $m[3][0] : null;
            $parent = isset($m[4]) && $m[4][1] >= 0 ? html_entity_decode($m[4][0], ENT_QUOTES | ENT_HTML5, 'UTF-8') : null;
            $name = $id !== '' ? "\"{$id}\"" : 'number '.($i + 1);

            while ($ancestors !== [] && $rows[end($ancestors)]['level'] >= $level) {
                array_pop($ancestors);
            }
            $above = $ancestors === [] ? null : end($ancestors);
            $depth = $above === null ? 0 : $rows[$above]['level'];

            if ($level > $depth + 1) {
                throw new InvalidArgumentException(
                    "ds::table-row {$name} is at level {$level} under a row at level {$depth}. A row is one level below the row it follows "
                    .'at most: the rows are in display order, each child straight after its parent.'
                );
            }
            if ($above !== null && $rows[$above]['expanded'] === null) {
                throw new InvalidArgumentException(
                    "ds::table-row {$rows[$above]['name']} has rows under it and no toggle: give it `expandable` (closed) or `:open=\"true\"`."
                );
            }
            if ($parent !== null && $parent !== ($above === null ? null : $rows[$above]['id'])) {
                throw new InvalidArgumentException(
                    "ds::table-row {$name} names \"{$parent}\" as its parent, but it follows "
                    .($above === null ? 'no row it could belong to' : $rows[$above]['name'])
                    .'. Children come straight after their parent, in display order: a host sorting a tree table sorts each set of '
                    .'siblings and keeps every child under its parent.'
                );
            }

            $hidden = false;
            foreach ($ancestors as $a) {
                $hidden = $hidden || $rows[$a]['expanded'] !== 'true';
            }

            $rows[$i] = [
                'tag' => $m[0][0],
                'at' => $m[0][1],
                'id' => $id,
                'name' => $name,
                'level' => $level,
                'expanded' => $expanded,
                'hidden' => $hidden,
                'group' => $above ?? -1,
            ];
            $groups[$above ?? -1][] = $i;
            $ancestors[] = $i;
        }

        $stop = null;
        foreach ($rows as $i => $row) {
            if (! $row['hidden']) {
                $stop = $i;
                break;
            }
        }

        foreach ($groups as $members) {
            foreach ($members as $pos => $i) {
                $rows[$i]['size'] = count($members);
                $rows[$i]['pos'] = $pos + 1;
            }
        }

        // From the end, so the offsets before each change still hold.
        foreach (array_reverse($rows, true) as $i => $row) {
            $tag = str_replace(
                ['aria-setsize="1" aria-posinset="1"', 'tabindex="-1"'],
                [
                    'aria-setsize="'.$row['size'].'" aria-posinset="'.$row['pos'].'"',
                    'tabindex="'.($i === $stop ? '0' : '-1').'"'.($row['hidden'] ? ' data-ds-row-hidden' : ''),
                ],
                $row['tag'],
            );
            $html = substr_replace($html, $tag, $row['at'], strlen($row['tag']));
        }

        return $html;
    }

    /**
     * The first cell of a row, its content wrapped so the toggle (or a space
     * as wide) sits before it at the row's indent. The lead is handed the
     * cell's words, which name the toggle. A row with no cell comes back as
     * it was.
     *
     * @param  \Closure(string): string  $lead  the markup before the content, given the cell's words
     */
    public static function firstCell(string $html, \Closure $lead): string
    {
        if (! preg_match('/<(t[dh])\b[^>]*>/', $html, $open, PREG_OFFSET_CAPTURE)) {
            return $html;
        }

        $start = $open[0][1] + strlen($open[0][0]);
        $end = strpos($html, '</'.$open[1][0].'>', $start);
        if ($end === false) {
            return $html;
        }

        $content = substr($html, $start, $end - $start);
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return substr($html, 0, $start).$lead($text).'<div class="min-w-0 flex-1">'.$content.'</div></div>'.substr($html, $end);
    }
}
