<?php

return [
    'schemas' => [
        'pages' => LibraryApp\Schemas\PageSchema::class,
        'shelves' => LibraryApp\Schemas\ShelfSchema::class,
        'unreadable' => LibraryApp\Schemas\UnreadableKeysSchema::class,
    ],

    'global' => [
        LibraryApp\Schemas\SiteSchema::class,
        LibraryApp\Schemas\SiteAgainSchema::class,
    ],
];
