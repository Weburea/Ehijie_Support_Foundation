<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\Csrf;
use Core\Exceptions\HttpException;
use Core\Request;
use Core\Response;
use Core\Session;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    private function passThrough(Request $request): Response
    {
        return (new Csrf())->handle($request, fn () => Response::html('Passed'));
    }

    private function assertRefused(Request $request): void
    {
        try {
            $this->passThrough($request);
            $this->fail('The request should have been refused.');
        } catch (HttpException $e) {
            $this->assertSame(419, $e->status());
        }
    }

    public function testGetRequestsNeedNoToken(): void
    {
        $this->assertSame('Passed', $this->passThrough(Request::create('GET', '/contact'))->body());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unsafeMethods(): array
    {
        return ['POST' => ['POST'], 'PUT' => ['PUT'], 'PATCH' => ['PATCH'], 'DELETE' => ['DELETE']];
    }

    #[DataProvider('unsafeMethods')]
    public function testRequestWithoutTokenIsRefused(string $method): void
    {
        Session::token();

        $this->assertRefused(Request::create($method, '/contact', ['message' => 'Hello']));
    }

    public function testWrongTokenIsRefused(): void
    {
        Session::token();

        $this->assertRefused(Request::create('POST', '/contact', ['_token' => str_repeat('a', 64)]));
    }

    public function testTokenIsRefusedWhenSessionHasNone(): void
    {
        $this->assertRefused(Request::create('POST', '/contact', ['_token' => '']));
    }

    public function testNonTextTokenIsRefused(): void
    {
        Session::token();

        $this->assertRefused(Request::create('POST', '/contact', ['_token' => ['array']]));
    }

    public function testCorrectTokenInFormPasses(): void
    {
        $token = Session::token();

        $response = $this->passThrough(Request::create('POST', '/contact', ['_token' => $token]));

        $this->assertSame('Passed', $response->body());
    }

    public function testCorrectTokenInHeaderPasses(): void
    {
        $token = Session::token();

        $response = $this->passThrough(Request::create('POST', '/contact', [], ['X-CSRF-TOKEN' => $token]));

        $this->assertSame('Passed', $response->body());
    }

    public function testTokenStaysTheSameWithinASessionAndChangesOnRegenerate(): void
    {
        $first = Session::token();
        $this->assertSame($first, Session::token());
        $this->assertSame(64, strlen($first));

        Session::regenerate();

        $this->assertNotSame($first, Session::token());
    }

    public function testCsrfFieldPrintsTheEscapedToken(): void
    {
        $this->assertSame('<input type="hidden" name="_token" value="' . Session::token() . '">', csrf_field());
    }
}
