<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

class CacheAdminPages
{
    private const CACHEABLE_ROUTES = [
        'admin.dashboard',
        'admin.applications.index',
        'admin.jobs.index',
        'admin.employees.index',
        'admin.interns.index',
        'admin.calon-nasabah.index',
        'admin.pendaftar.index',
        'admin.sertifikat.index',
        'admin.pengaturan.index',
    ];

    private const TTL_SECONDS = 5;

    private const CSRF_PLACEHOLDER = '__ADMIN_CSRF_TOKEN__';

    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! $request->isMethod('GET')
            || ! $request->routeIs(...self::CACHEABLE_ROUTES)
            || $request->expectsJson()
            || $request->isXmlHttpRequest()
            || ! $request->hasSession()
        ) {
            return $next($request);
        }

        $session = $request->session();
        $flashKeys = array_merge(
            $session->get('_flash.new', []),
            $session->get('_flash.old', []),
        );

        if ($flashKeys !== []) {
            return $next($request);
        }

        $cacheKey = 'admin-page-html:v1:'.hash('sha256', implode('|', [
            (string) $request->user()?->getAuthIdentifier(),
            (string) $request->user()?->role,
            $request->fullUrl(),
        ]));
        $csrfToken = $session->token();

        $uncachedResponse = null;
        $cachedResponse = Cache::store('file')->remember(
            $cacheKey,
            self::TTL_SECONDS,
            function () use ($next, $request, $csrfToken, &$uncachedResponse): ?array {
                $uncachedResponse = $next($request);
                $contentType = strtolower((string) $uncachedResponse->headers->get('Content-Type'));
                $content = $uncachedResponse->getContent();

                if (
                    $uncachedResponse->getStatusCode() !== Response::HTTP_OK
                    || ! str_starts_with($contentType, 'text/html')
                    || ! is_string($content)
                ) {
                    return null;
                }

                $content = str_replace($csrfToken, self::CSRF_PLACEHOLDER, $content);
                $headers = $uncachedResponse->headers->all();
                unset($headers['set-cookie'], $headers['content-length']);

                return [
                    'content' => $content,
                    'status' => $uncachedResponse->getStatusCode(),
                    'headers' => $headers,
                ];
            },
        );

        if ($uncachedResponse instanceof Response) {
            return $uncachedResponse;
        }

        if (! is_array($cachedResponse)) {
            throw new LogicException('The admin page cache returned an invalid response.');
        }

        $cachedResponse['content'] = str_replace(
            self::CSRF_PLACEHOLDER,
            $csrfToken,
            $cachedResponse['content'],
        );

        return response(
            $cachedResponse['content'],
            $cachedResponse['status'],
            $cachedResponse['headers'],
        );
    }
}
