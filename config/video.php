<?php

return [
    'ffprobe_binary' => env('FFPROBE_BINARY', 'ffprobe'),

    'upload_max_kb' => (int) env('VIDEO_UPLOAD_MAX_KB', 512000),
];
