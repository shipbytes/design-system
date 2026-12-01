<?php

/*
 * The JSON viewer recipe: the classes Support\Json writes into every node of
 * ds::json-viewer. A plain PHP file under resources/views for the reason
 * partials/field.php is: a consumer's Tailwind scans resources/views and
 * nothing else, so a class written in src/ would compile here and be missing
 * in every app. Read through Support\Json::recipe(), never copied.
 *
 * Colours are the code block's token variables (theme.css, on
 * [data-ds-code]), so a viewer and a highlighted block beside it agree, in
 * both themes. Colour is never the only signal: strings are quoted, null and
 * the booleans are words, and the brackets and counts say what a node is.
 */

return [
    /*
     * Each details sets two custom properties for its own summary: what
     * shows closed and what shows open. Custom properties inherit, so the
     * nearest details wins; a group-open variant would match ANY open
     * ancestor, and a closed node inside an open one would read as open.
     */
    'details' => '[--ds-closed:inline] [--ds-opened:none] open:[--ds-closed:none] open:[--ds-opened:inline]',
    'whenClosed' => '[display:var(--ds-closed)]',
    'whenOpen' => '[display:var(--ds-opened)]',

    // Every row, a summary or a leaf. The rows are the tree's stops with the
    // script, so each draws the ring inside: the scroll box is tight. The
    // end padding is room for the copy actions.
    'row' => 'min-h-6 rounded-chip ps-6 -indent-5 pe-16 list-inside focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring',
    // The browser's own disclosure triangle, which follows its own details
    // and the reading direction with no help; a leaf draws one in no colour,
    // so its key lines up with its siblings'.
    'summary' => 'list-item cursor-pointer marker:text-fg-muted hover:bg-fg/5',
    'leaf' => 'list-item [list-style-type:disclosure-closed] marker:text-transparent',

    'key' => 'text-(--ds-code-parameter)',
    'punctuation' => 'text-(--ds-code-punctuation)',
    'count' => 'ms-1.5 font-sans text-meta text-fg-muted',

    'string' => 'whitespace-pre-wrap break-all text-(--ds-code-string)',
    'number' => 'text-(--ds-code-constant)',
    'boolean' => 'text-(--ds-code-keyword)',
    'null' => 'text-(--ds-code-keyword) italic',
    'link' => 'underline decoration-1 underline-offset-2 hover:decoration-2',

    'children' => 'ms-1.5 border-s border-divider ps-3',
    'close' => 'ps-5 text-(--ds-code-punctuation)',

    // "Show more" on a long string, "Show 40 more" past maxItems, and the
    // note in a node past the budget.
    'more' => 'ms-1.5 font-sans text-meta text-accent',
    'full' => 'block whitespace-pre-wrap break-all ps-5 pe-16 text-(--ds-code-string)',
    'stub' => 'block ps-5 font-sans text-meta text-fg-muted',
];
