<?php

return [
    // Disabled because Blaze 1.x does not escape apostrophes in absolute paths.
    'enabled' => env('BLAZE_ENABLED', false),

    'debug' => env('BLAZE_DEBUG', false),
];
