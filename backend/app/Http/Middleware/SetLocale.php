<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*')) {
            return $next($request);
        }
        $language = $request->getPreferredLanguage(['en', 'ar']) ?? 'en';
        app()->setLocale($language);
        $request->attributes->set('request_id', (string) Str::uuid());
        $request->headers->set('Accept', 'application/json');
        $response = $next($request);
        if ($response->getStatusCode() >= 400 && ! $response->headers->has('X-Request-ID')) {
            $response = self::error($request, $response);
        }
        $response->headers->set('X-Request-ID', $request->attributes->get('request_id'));
        $response->headers->set('Content-Language', $language);
        $response->setVary('Accept-Language', false);
        if ($request->isMethod('GET') && $response->isOk() && $request->is('api/v1/products', 'api/v1/products/*', 'api/v1/home', 'api/v1/categories', 'api/v1/vendors', 'api/v1/vendors/*')) {
            $response->setPrivate()->setEtag(hash('sha256', $response->getContent()));
            $response->isNotModified($request);
        }

        return $response;
    }

    public static function error(Request $request, Response $response): Response
    {
        if (! $request->is('api/*') || $response->getStatusCode() < 400) {
            return $response;
        }
        $status = $response->getStatusCode();
        $code = match ($status) {
            401 => 'unauthenticated',403 => 'forbidden',404 => 'not_found',405 => 'method_not_allowed',409 => 'conflict',422 => 'validation_failed',429 => 'rate_limited',503 => 'unavailable',default => 'server_error'
        };
        $id = $request->attributes->get('request_id') ?? (string) Str::uuid();
        $body = json_decode($response->getContent() ?: '{}', true);
        $errors = $status === 422 ? ($body['errors'] ?? []) : [];
        $message = __('api.'.$code);
        if ($status === 422 && app()->getLocale() === 'en' && isset($body['message'])) {
            $message = $body['message'];
        }
        if (app()->getLocale() === 'ar') {
            foreach ($errors as $key => $values) {
                $errors[$key] = array_map(fn ($v) => trans()->has('api.'.$v) ? __('api.'.$v) : __('api.invalid_field'), $values);
            }
        }
        $result = response()->json(['code' => $code, 'message' => $message, 'errors' => (object) $errors, 'request_id' => $id], $status, ['X-Request-ID' => $id, 'Content-Language' => app()->getLocale()]);
        foreach (['Retry-After', 'Allow', 'WWW-Authenticate', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'] as $key) {
            if ($response->headers->has($key)) {
                $result->headers->set($key, $response->headers->get($key));
            }
        }

        return $result;
    }
}
