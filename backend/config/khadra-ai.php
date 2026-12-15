<?php

return [
    'gemini_api_key' => env('KHADRA_GEMINI_API_KEY'),
    'gemini_model' => env('KHADRA_GEMINI_MODEL'),
    'enabled' => env('KHADRA_AI_ENABLED', false),

    'provider' => env('KHADRA_AI_PROVIDER', 'disabled'),

    'model' => env('KHADRA_AI_MODEL'),

    'api_key' => env('KHADRA_AI_API_KEY'),

    'images_enabled' => env('KHADRA_AI_IMAGES_ENABLED', false),

    'max_message_length' => 4000,

    'max_image_kb' => 5120,

    'max_context_messages' => 20,

    'storage_disk' => 'khadra_ai_private',
];