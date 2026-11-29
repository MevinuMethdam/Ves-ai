<?php

return [
    'agents_url' => env('VES_AI_AGENTS_URL', 'http://127.0.0.1:8001'),
    'agents_timeout' => (int) env('VES_AI_AGENTS_TIMEOUT', 12),
];
