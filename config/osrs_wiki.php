<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OSRS Wiki API and URLs
    |--------------------------------------------------------------------------
    |
    | Base URLs for accessing the OSRS Wiki. The 'raw' action is used
    | to get the raw, unparsed wikitext of a page, which is ideal
    | for our parser.
    |
    */
    'base_url' => 'https://oldschool.runescape.wiki',

    'api_path' => '/w/api.php',

    /*
    |--------------------------------------------------------------------------
    | User-Agent
    |--------------------------------------------------------------------------
    |
    | It is good practice to set a custom User-Agent when scraping.
    | This identifies your application to the wiki administrators.
    | See: https://oldschool.runescape.wiki/w/OSRS_Wiki:Bot_policy
    |
    */
    'user_agent' => env('OSRS_WIKI_USER_AGENT'),

    /*
    |--------------------------------------------------------------------------
    | Pages and Categories
    |--------------------------------------------------------------------------
    |
    | The starting points for discovering all item pages.
    |
    */
    'categories' => [
        'items' => 'Category:Items',
    ],
];
