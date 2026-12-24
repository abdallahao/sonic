<?php

return ['paths' => ['api/*'], 'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], 'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))))), 'allowed_origins_patterns' => [], 'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'Accept-Language', 'Idempotency-Key', 'If-None-Match'], 'exposed_headers' => ['X-Request-ID', 'Retry-After', 'ETag', 'X-Total', 'X-Last-Page'], 'max_age' => 600, 'supports_credentials' => false];
