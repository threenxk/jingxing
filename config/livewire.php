<?php

return [
    'temporary_file_upload' => [
        'rules' => ['required', 'file', 'max:' . env('VIDEO_UPLOAD_MAX_KB', 512000)],
    ],
];
