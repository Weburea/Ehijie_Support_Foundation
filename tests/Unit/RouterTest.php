<?php

declare(strict_types=1);

namespace Tests\Unit;

use Closure;
use Core\Exceptions\HttpException;
use Core\Exceptions\NotFoundException;
use Core\Middleware;
use Core\Request;
use Core\Response;
use Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    protected function setUp(): void
    {
        RecordingMiddleware::$calls = [];
    }

    public function testMatchesAStaticRoute(): void
    {
        $router = new Router();
        $router->get('/about', fn () => 'About page');

        $response = $router->dispatch(Request::create('GET', '/about'));

        $this->assertSame(200, $response->status());
        $this->assertSame('About page', $response->body());
    }

    public function testMatchesTheHomeRoute(): void
    {
        $router = new Router();
        $router->get('/', fn () => 'Home');

        $this->assertSame('Home', $router->dispatch(Request::create('GET', '/'))->body());
    }

    public function testPassesRouteParametersToTheAction(): void
    {
        $router = new Router();
        $router->get('/events/{slug}', fn (Request $request, string $slug) => $slug . '|' . $request->routeParam('slug'));

        $response = $router->dispatch(Request::create('GET', '/events/christmas-outreach-2026'));

        $this->assertSame('christmas-outreach-2026|christmas-outreach-2026', $response->body());
    }

    public function testCallsAControllerMethod(): void
    {
        $router = new Router();
        $router->get('/programs/{slug}', [FakeController::class, 'show']);

        $this->assertSame('Program: widows-heart', $router->dispatch(Request::create('GET', '/programs/widows-heart'))->body());
    }

    public function testIgnoresTrailingSlashAndQueryString(): void
    {
        $router = new Router();
        $router->get('/events', fn () => 'Events');

        $this->assertSame('Events', $router->dispatch(Request::create('GET', '/events/?page=2'))->body());
    }

    public function testSubfolderIsStrippedFromThePath(): void
    {
        $site = '/ehijie-support-foundation-starter';

        // Passed into public/ by the root .htaccess, as under XAMPP.
        $this->assertSame('/events', Request::stripBaseFolder($site . '/events', $site . '/public/index.php'));
        $this->assertSame('/', Request::stripBaseFolder($site, $site . '/public/index.php'));
        $this->assertSame('/', Request::stripBaseFolder($site . '/', $site . '/public/index.php'));
        // Domain pointed at public/, as on the live server.
        $this->assertSame('/events', Request::stripBaseFolder('/events', '/index.php'));
        // A path that only starts with the same letters is left alone.
        $this->assertSame($site . '-old/x', Request::stripBaseFolder($site . '-old/x', $site . '/public/index.php'));
    }

    public function testAParameterDoesNotMatchAcrossSegments(): void
    {
        $router = new Router();
        $router->get('/events/{slug}', fn () => 'Event');

        $this->expectException(NotFoundException::class);
        $router->dispatch(Request::create('GET', '/events/a/b'));
    }

    public function testUnknownAddressThrowsNotFound(): void
    {
        $router = new Router();
        $router->get('/', fn () => 'Home');

        try {
            $router->dispatch(Request::create('GET', '/does-not-exist'));
            $this->fail('Expected a 404.');
        } catch (NotFoundException $e) {
            $this->assertSame(404, $e->status());
        }
    }

    public function testWrongMethodGives405WithAllowHeader(): void
    {
        $router = new Router();
        $router->get('/contact', fn () => 'Form');

        try {
            $router->dispatch(Request::create('POST', '/contact'));
            $this->fail('Expected a 405.');
        } catch (HttpException $e) {
            $this->assertSame(405, $e->status());
            $this->assertSame('GET, HEAD', $e->headers()['Allow']);
        }
    }

    public function testHeadRequestsUseGetRoutes(): void
    {
        $router = new Router();
        $router->get('/about', fn () => 'About');

        $this->assertSame(200, $router->dispatch(Request::create('HEAD', '/about'))->status());
    }

    public function testGroupsAddPrefixAndRunMiddlewareInOrder(): void
    {
        $router = new Router(['first' => RecordingMiddleware::class, 'second' => SecondMiddleware::class]);
        $router->group(['prefix' => 'manage', 'middleware' => ['first']], function (Router $router): void {
            $router->get('/events', function (): string {
                RecordingMiddleware::$calls[] = 'action';

                return 'Admin events';
            }, ['second:a,b']);
        });

        $response = $router->dispatch(Request::create('GET', '/manage/events'));

        $this->assertSame('Admin events', $response->body());
        $this->assertSame(['first', 'second:a,b', 'action'], RecordingMiddleware::$calls);
    }

    public function testMiddlewareCanStopTheRequest(): void
    {
        $router = new Router(['block' => BlockingMiddleware::class]);
        $router->get('/private', fn () => 'Secret', ['block']);

        $response = $router->dispatch(Request::create('GET', '/private'));

        $this->assertSame(403, $response->status());
        $this->assertSame('Blocked', $response->body());
    }

    public function testUnknownMiddlewareNameIsAnError(): void
    {
        $router = new Router();
        $router->get('/', fn () => 'Home', ['missing']);

        $this->expectException(\InvalidArgumentException::class);
        $router->dispatch(Request::create('GET', '/'));
    }
}

final class FakeController
{
    public function show(Request $request, string $slug): Response
    {
        return Response::html('Program: ' . $slug);
    }
}

final class RecordingMiddleware implements Middleware
{
    /** @var list<string> */
    public static array $calls = [];

    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        self::$calls[] = 'first';

        return $next($request);
    }
}

final class SecondMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        RecordingMiddleware::$calls[] = 'second:' . implode(',', $params);

        return $next($request);
    }
}

final class BlockingMiddleware implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        return Response::html('Blocked', 403);
    }
}
