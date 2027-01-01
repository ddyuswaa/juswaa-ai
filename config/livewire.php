<?php


/**
 * Provides configuration for livewire.
 */

return [
    'temporary_file_upload' => [
        'rules' => 'required|file|max:5120',
        'middleware' => 'throttle:60,1',
    ],
];
