<?php

return [
    'use_python' => (bool) env('MERQADO_USE_PYTHON', false),
    'python_binary' => env('MERQADO_PYTHON_BINARY', 'python'),
    'storage_dir' => storage_path('app/merqado'),
    'python_dir' => base_path('python'),
    'python_timeout' => (int) env('MERQADO_PYTHON_TIMEOUT', 30),
];
