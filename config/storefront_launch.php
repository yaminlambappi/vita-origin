<?php

return [
    'insights_enabled' => env('INSIGHTS_ENABLED', true),
    'engineer_availability_line' => env('ENGINEER_AVAILABILITY_LINE'),
    'project_inquiries_to' => 'hello@vita-origin.local',

    'assistant' => [
        'enabled' => env('STUDIO_ASSISTANT_ENABLED', true),
        'project' => env('GOOGLE_CLOUD_PROJECT', 'vidgen-504817'),
        'model' => env('STUDIO_ASSISTANT_MODEL', 'gemini-3.1-flash-lite'),
    ],

    'chatbot' => [
        'enabled' => env('CHATBOT_ENABLED', false),
        'api_key' => env('GEMINI_API_KEY'),
        'daily_cap' => (int) env('CHATBOT_DAILY_CAP', 200),
    ],
];
