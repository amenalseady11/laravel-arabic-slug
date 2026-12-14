<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mode
    |--------------------------------------------------------------------------
    |
    | "arabic" keeps Arabic letters in the slug: /posts/أفضل-مطاعم-جدة.
    | Browsers show it as Arabic and Google reads it as Arabic.
    | "transliterate" turns Arabic letters into Latin ones: afdl-mtaam-jdh.
    |
    */

    'mode' => 'arabic',

    'separator' => '-',

    /* Longest slug in characters. Cut at a word boundary. 0 means no limit. */
    'max_length' => 80,

    /* Write أ إ آ ٱ as ا, so "أحمد" and "احمد" give the same slug. */
    'normalize_alef' => false,

    /* Turn ٠١٢٣٤٥٦٧٨٩ into 0123456789. */
    'latin_digits' => true,

    /* Words to leave out of slugs, for example ['في', 'من', 'على', 'the', 'a']. */
    'stop_words' => [],

    /*
    |--------------------------------------------------------------------------
    | Eloquent models (HasArabicSlug)
    |--------------------------------------------------------------------------
    */

    'model' => [
        'source' => 'title',
        'column' => 'slug',
        'unique' => true,
        // Make a new slug when the source changes. Off by default so old links keep working.
        'update_on_change' => false,
    ],

];
