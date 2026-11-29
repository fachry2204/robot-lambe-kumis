<?php
return [
    'openai' => ['key' => env('OPENAI_API_KEY')],
    'buffer' => ['token' => env('BUFFER_ACCESS_TOKEN'), 'channel_id' => env('BUFFER_CHANNEL_ID')],
];
