<?php
return [
    'openai' => ['key' => env('OPENAI_API_KEY')],
    'buffer' => ['token' => env('BUFFER_ACCESS_TOKEN'), 'channel_id' => env('BUFFER_CHANNEL_ID')],
    'news_radar' => ['admin_token' => env('NEWS_RADAR_ADMIN_TOKEN')],
    'lk_media' => ['token' => env('LK_MEDIA_API_TOKEN')],
];
