<?php

$resolvedAi = \App\Services\Audit\AiGapSynthesizer::resolveProviderConfig([
    'OPENROUTER_API_KEY' => env('OPENROUTER_API_KEY'),
    'OPENAI_API_KEY' => env('OPENAI_API_KEY'),
    'GEMINI_API_KEY' => env('GEMINI_API_KEY'),
    'AUDIT_AI_BASE_URL' => env('AUDIT_AI_BASE_URL'),
    'AUDIT_AI_MODEL' => env('AUDIT_AI_MODEL'),
    'AUDIT_AI_MAX_TOKENS' => env('AUDIT_AI_MAX_TOKENS'),
]);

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
        'provider' => $resolvedAi['provider'],
        'api_key' => $resolvedAi['api_key'],
        'base_url' => $resolvedAi['base_url'],
        'model' => $resolvedAi['model'],
        'fallback_model' => $resolvedAi['fallback_model'],
        'max_tokens' => $resolvedAi['max_tokens'],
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
