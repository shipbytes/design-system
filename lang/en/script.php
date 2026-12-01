<?php

/*
 * Every word the package's script writes into the page, in English. The
 * script has none of its own: each component's view hands these to it, in
 * the server's locale, so a page rendered in French is French in the browser
 * too. A prop you pass still wins.
 */

return [
    'clamp' => [
        'more' => 'Show more',
        'read_more' => 'Read more',
        'less' => 'Show less',
    ],

    'inline-edit' => [
        'edit' => 'Edit :label',
        'edit_value' => 'Edit :label: :value',
    ],

    'audio' => [
        'label' => 'Recording',
        'speed' => 'Playback speed',
        'back' => 'Back 10 seconds',
        'forward' => 'Forward 10 seconds',
        'seek' => 'Seek',
        'mute' => 'Mute',
        'volume' => 'Volume',
        'download' => 'Download',
        'transcript' => 'Transcript',
        'words' => [
            'play' => 'Play',
            'pause' => 'Pause',
            'of' => ':now of :total',
            'error' => 'This recording could not be played.',
        ],
        // [one, many], as in "1 minute 5 seconds".
        'units' => [
            'hour' => ['hour', 'hours'],
            'minute' => ['minute', 'minutes'],
            'second' => ['second', 'seconds'],
        ],
    ],

    'dictation' => [
        'start' => 'Dictate',
        'stop' => 'Stop dictation',
        'listening' => 'Listening…',
        // By the Web Speech API's error code.
        'errors' => [
            'not-allowed' => 'Microphone permission was denied.',
            'service-not-allowed' => 'Dictation is not allowed here.',
            'no-speech' => 'No speech was heard.',
            'audio-capture' => 'No microphone was found.',
            'network' => 'Dictation needs a network connection.',
            'language-not-supported' => 'Dictation does not support this language.',
            'other' => 'Dictation stopped.',
        ],
    ],

    'lightbox' => [
        'label' => 'Photo :n of :total',
        'zoom' => 'Zoom',
        'download' => 'Download',
        'original' => 'Open original',
        'close' => 'Close',
        'failed' => 'This photo could not be loaded.',
        'retry' => 'Try again',
        'previous' => 'Previous photo',
        'next' => 'Next photo',
        'strip' => 'Photos',
    ],

    'code' => [
        'code' => 'Code',
        'language' => ':language code',
    ],

    'pull-refresh' => [
        'refresh' => 'Refresh',
        'updated' => 'Updated',
    ],
];
