<?php

return [
    'cache_hours' => (int) env('AUDIT_CACHE_HOURS', 24),

    'http' => [
        'timeout' => (int) env('AUDIT_HTTP_TIMEOUT_SECONDS', 8),
        'connect_timeout' => (int) env('AUDIT_HTTP_CONNECT_TIMEOUT_SECONDS', 3),
        'max_bytes' => (int) env('AUDIT_HTTP_MAX_BYTES', 2097152),
        'max_redirects' => (int) env('AUDIT_HTTP_MAX_REDIRECTS', 3),
        'user_agent' => env('AUDIT_USER_AGENT', 'LegacyaAuditBot/1.0 (+https://legacya-portofolio.vercel.app)'),
    ],

    'pagespeed' => [
        'api_key' => env('PAGESPEED_API_KEY'),
        'endpoint' => env('PAGESPEED_API_ENDPOINT', 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed'),
        'timeout' => (int) env('PAGESPEED_TIMEOUT_SECONDS', 12),
    ],

    'ai' => [
        'api_key' => env('OPENROUTER_API_KEY') ?: env('OPENAI_API_KEY'),
        'base_url' => rtrim((string) env('AUDIT_AI_BASE_URL', 'https://openrouter.ai/api/v1'), '/'),
        'model' => env('AUDIT_AI_MODEL', 'openai/gpt-4o-mini'),
        'max_tokens' => min(600, max(100, (int) env('AUDIT_AI_MAX_TOKENS', 600))),
        'timeout' => (int) env('AUDIT_AI_TIMEOUT_SECONDS', 10),
    ],

    'studio' => [
        'name' => 'Legacya Sphere',
        'whatsapp' => env('LEGACYA_WHATSAPP_NUMBER', '6285156862140'),
        'email' => env('LEGACYA_CONTACT_EMAIL', 'legacyasphere@gmail.com'),
        'portfolio_url' => env('LEGACYA_PORTFOLIO_URL', 'https://legacya-portofolio.vercel.app'),
    ],

    'unlock_cookie' => 'legacya_audit_unlock',
];
