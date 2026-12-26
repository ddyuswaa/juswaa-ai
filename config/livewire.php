<?php

return [
    'temporary_file_upload' => [
        'middleware' => 'throttle:20,1',
    ],
];
