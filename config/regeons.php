<?php

declare(strict_types=1);

return [
    // Where regeons:add and regeons:remove write; null = base_path('regeons-data'). Commit this folder.
    'path' => env('REGEONS_DATA_PATH'),
];
