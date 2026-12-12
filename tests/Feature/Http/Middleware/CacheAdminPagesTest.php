<?php

namespace Tests\Feature\Http\Middleware;

use App\Http\Middleware\CacheAdminPages;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class CacheAdminPagesTest extends TestCase
{
    public function test_html_cache_expires_after_five_seconds_and_refreshes_csrf_tokens(): void
    {
        $user = (new User)->forceFill([
            'id' => 987654321,
            'role' => 'admin',
        ]);
        $session = new Store('test-session', new ArraySessionHandler(30), 'cache-admin-test-session');
        $session->start();

        $request = Request::create('http://localhost/admin/calon-nasabah?cache_test=ttl');
        $route = new Route(['GET'], 'admin/calon-nasabah', static fn () => null);
        $route->name('admin.calon-nasabah.index');
        $request->setRouteResolver(static fn () => $route);
        $request->setUserResolver(static fn () => $user);
        $request->setLaravelSession($session);

        $cacheKey = 'admin-page-html:v1:'.hash('sha256', implode('|', [
            (string) $user->getAuthIdentifier(),
            (string) $user->role,
            $request->fullUrl(),
        ]));
        Cache::store('file')->forget($cacheKey);

        $renderedPages = 0;
        $next = function (Request $request) use (&$renderedPages): Response {
            $renderedPages++;

            return new Response(
                'page-'.$renderedPages.' token-'.$request->session()->token(),
                Response::HTTP_OK,
                ['Content-Type' => 'text/html; charset=UTF-8'],
            );
        };
        $middleware = new CacheAdminPages;

        try {
            $firstResponse = $middleware->handle($request, $next);
            $this->assertSame('page-1 token-'.$session->token(), $firstResponse->getContent());

            $session->put('_token', 'new-csrf-token');
            $cachedResponse = $middleware->handle($request, $next);
            $this->assertSame('page-1 token-new-csrf-token', $cachedResponse->getContent());
            $this->assertSame(1, $renderedPages);

            $this->travel(6)->seconds();
            $expiredResponse = $middleware->handle($request, $next);
            $this->assertSame('page-2 token-new-csrf-token', $expiredResponse->getContent());
            $this->assertSame(2, $renderedPages);
        } finally {
            $this->travelBack();
            Cache::store('file')->forget($cacheKey);
        }
    }
}
