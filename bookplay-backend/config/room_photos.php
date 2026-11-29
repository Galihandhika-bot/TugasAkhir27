<?php

return [
    // Hard limits used by the admin upload form, the API and the uploader service.
    'max_per_room' => (int) env('ROOM_PHOTOS_MAX', 8),
    'max_kilobytes' => (int) env('ROOM_PHOTOS_MAX_KB', 4096),
    'max_width' => (int) env('ROOM_PHOTOS_MAX_WIDTH', 1600),
    'quality' => (int) env('ROOM_PHOTOS_QUALITY', 82),
    'disk' => env('ROOM_PHOTOS_DISK', 'public'),
];
