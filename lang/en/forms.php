<?php

/*
 * The form controls' own words, in English: what ds::input, ds::date-picker,
 * ds::tag-input and the other controls say when you have not given them
 * words of your own. A prop you pass still wins over every line here.
 *
 * Publish with `php artisan vendor:publish --tag=blade-ui-lang` and edit
 * lang/vendor/ds/{locale}/forms.php; a file holding only the lines you
 * change is enough. `:name` and the like are filled in by the component.
 */

return [
    // Shared by several controls.
    'clear' => 'Clear',
    'clear_named' => 'Clear :name',
    'cancel' => 'Cancel',
    'apply' => 'Apply',
    'save' => 'Save',
    'remove' => 'Remove',
    'no_matches' => 'No matches',
    'loading' => 'Loading…',

    'input' => [
        'reveal' => 'Show password',
    ],

    'number-field' => [
        'decrease' => 'Decrease',
        'increase' => 'Increase',
    ],

    'slider' => [
        'value' => 'Value',
    ],

    // Spoken by the script; :tag is the tag, :max the limit.
    'tag-input' => [
        'remove' => 'Remove :tag',
        'added' => 'Added :tag.',
        'removed' => 'Removed :tag.',
        'duplicate' => ':tag is already in the list.',
        'invalid' => ':tag is not an email address.',
        'max' => 'No more than :max can be added.',
    ],

    'phone-input' => [
        'country' => 'Country',
        'search' => 'Search countries',
        'empty' => 'No countries match',
        'words' => [
            'short' => 'This number looks too short for :country.',
            'long' => 'This number looks too long for :country.',
        ],
    ],

    'shortcut-input' => [
        'placeholder' => 'Record shortcut',
        'prompt' => 'Press keys…',
        'recording' => 'Recording. Press the keys, or Escape to cancel.',
        'cancelled' => 'Recording cancelled.',
        'cleared' => 'Shortcut cleared.',
        'set' => 'Shortcut set to :keys.',
        'bare' => 'Hold Ctrl or Alt with the key.',
        'bareMac' => 'Hold Command, Control or Option with the key.',
        'conflict' => 'Already used by :use.',
    ],

    'mention-input' => [
        'list' => 'Suggestions',
    ],

    'combobox' => [
        'placeholder' => 'Search…',
    ],

    'select' => [
        'placeholder' => 'Select…',
    ],

    'copy-button' => [
        'label' => 'Copy',
        'copied' => 'Copied',
    ],

    'confirm-button' => [
        'label' => 'Delete',
        'question' => 'Are you sure?',
    ],

    'hold-button' => [
        'label' => 'Hold to confirm',
        'armed' => 'Press again to confirm',
    ],

    'filter-bar' => [
        'label' => 'Filters',
        'reset' => 'Clear all',
        'applied' => 'Applied filters',
    ],

    'filter-chip' => [
        'remove' => 'Remove filter',
    ],

    'theme-switcher' => [
        'label' => 'Theme',
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System',
    ],

    // Four, weakest first.
    'password-strength' => [
        'levels' => ['Weak', 'Fair', 'Good', 'Strong'],
    ],

    // ds::calendar's words, and ds::date-picker's (all but the last three).
    'calendar' => [
        'previous' => 'Previous month',
        'next' => 'Next month',
        'month' => 'Month',
        'year' => 'Year',
        'week' => 'Week',
        'weekShort' => 'Wk',
        'event' => ':count event',
        'events' => ':count events',
        'marked' => 'marked',
        'date' => 'Date',
        'from' => 'From',
        'to' => 'To',
    ],

    'date-picker' => [
        'choose_date' => 'Choose a date',
        'choose_period' => 'Choose a period',
        'start' => 'Start',
        'end' => 'End',
        'presets' => 'Presets',
        'done' => 'Done',
    ],

    'file-upload' => [
        'list' => 'Uploads',
        'summary' => ':done of :total uploaded',
        'uploading' => 'Uploading',
        'retry' => 'Retry',
        'status' => [
            'queued' => 'Waiting',
            'uploading' => 'Uploading',
            'done' => 'Uploaded',
            'failed' => 'Failed',
        ],
    ],

    'save-bar' => [
        'message' => 'You have unsaved changes',
        'discard' => 'Discard',
    ],

    'avatar-upload' => [
        'label' => 'Photo',
        'change' => 'Change',
        'crop' => 'Crop area',
        'zoom' => 'Zoom',
        'type' => 'Choose an image.',
        'type_of' => 'Choose a :types image.',
        'size' => 'Choose an image of :size or less.',
        'unreadable' => 'That file could not be read as an image.',
        'remove' => 'Remove photo',
        'rotate' => 'Rotate',
    ],

    'color-picker' => [
        'colour' => 'Colour',
        'picker' => ':name picker',
        'format' => 'Format',
        'eyedropper' => 'Pick a colour from the screen',
        'hex' => 'Hex',
        'presets' => 'Presets',
        'red' => 'Red',
        'green' => 'Green',
        'blue' => 'Blue',
        'lightness' => 'Lightness',
        'contrast' => 'Contrast with :colour',
        'words' => [
            'saturation' => 'Saturation',
            'brightness' => 'Brightness',
            'hue' => 'Hue',
            'alpha' => 'Opacity',
            'none' => 'No colour',
        ],
    ],

    'rating' => [
        'none' => 'No rating',
        'unrated' => 'Not rated',
        'out_of' => ':value out of :max',
    ],

    'money-input' => [
        'currency' => 'Currency',
    ],

    'otp-input' => [
        'digit' => 'Digit',
        'character' => 'Character',
    ],
];
