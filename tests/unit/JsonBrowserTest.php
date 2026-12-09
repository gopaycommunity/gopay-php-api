<?php

namespace GoPay\Tests\Unit;

use GoPay\Definition\RequestMethods;
use GoPay\Http\JsonBrowser;
use GoPay\Http\Log\Logger;
use GoPay\Http\Request;
use GoPay\Http\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * JsonBrowser creates its Guzzle client internally, so only the transport error path
 * can be tested offline. HTTP responses (including ClientException) are covered by
 * the integration tests.
 */
class JsonBrowserTest extends TestCase
{
    public function testTransportErrorIsConvertedToStatus500(): void
    {
        $logger = $this->createRecordingLogger();
        $browser = new JsonBrowser($logger, 5);
        $request = $this->createUnreachableRequest();

        $response = $browser->send($request);

        $this->assertSame(500, $response->statusCode);
        $this->assertFalse($response->hasSucceed());
        $this->assertSame([], $response->json);
        $this->assertStringContainsString('unsupported', $response->rawBody);
        $this->assertCount(1, $logger->logged);
        $this->assertEquals($request, $logger->logged[0][0]);
        $this->assertSame($response, $logger->logged[0][1]);
    }

    /**
     * Body is false when JSON encoding fails. guzzlehttp/psr7 3 (Guzzle 8) rejects a bool body
     * with a TypeError that would escape send(), so an empty body is sent instead and the request
     * fails on the unsupported scheme like any other.
     */
    public function testFalseBodyIsSentAsEmptyBody(): void
    {
        $logger = $this->createRecordingLogger();
        $request = $this->createUnreachableRequest();
        $request->body = false;

        $response = (new JsonBrowser($logger, 5))->send($request);

        $this->assertSame(500, $response->statusCode);
        $this->assertStringContainsString('unsupported', $response->rawBody);
        $this->assertFalse($request->body, 'Sent request must not be modified');
        $this->assertCount(1, $logger->logged);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAuthorizationHeaders(): iterable
    {
        yield 'bearer token' => ['Bearer AAA.secret-token', 'Bearer ***'];
        yield 'basic credentials' => ['Basic ' . base64_encode('client:secret'), 'Basic ***'];
        yield 'without scheme' => ['secret-token', '***'];
    }

    #[DataProvider('provideAuthorizationHeaders')]
    public function testLoggerReceivesRedactedAuthorizationHeader(string $authorization, string $expected): void
    {
        $logger = $this->createRecordingLogger();
        $request = $this->createUnreachableRequest();
        $request->headers = [
            'Accept' => 'application/json',
            'Authorization' => $authorization,
        ];

        (new JsonBrowser($logger, 5))->send($request);

        $logged = $logger->logged[0][0];
        $this->assertNotSame($request, $logged);
        $this->assertSame(['Accept' => 'application/json', 'Authorization' => $expected], $logged->headers);
        $this->assertSame($request->method, $logged->method);
        $this->assertSame($request->url, $logged->url);
        $this->assertSame($request->body, $logged->body);
        $this->assertSame($authorization, $request->headers['Authorization'], 'Sent request must not be modified');
    }

    public function testAuthorizationHeaderNameIsMatchedCaseInsensitively(): void
    {
        $logger = $this->createRecordingLogger();
        $request = $this->createUnreachableRequest();
        $request->headers = ['authorization' => 'Bearer secret-token'];

        (new JsonBrowser($logger, 5))->send($request);

        $this->assertSame(['authorization' => 'Bearer ***'], $logger->logged[0][0]->headers);
    }

    public function testLoggerReceivesRedactedAccessToken(): void
    {
        $response = new Response('{"token_type":"bearer","access_token":"secret-token","expires_in":1800}');
        $response->statusCode = '200';
        $response->json = ['token_type' => 'bearer', 'access_token' => 'secret-token', 'expires_in' => 1800];

        $redacted = $this->redactResponse($response);

        $this->assertNotSame($response, $redacted);
        $this->assertSame('200', $redacted->statusCode);
        $this->assertSame(['token_type' => 'bearer', 'access_token' => '***', 'expires_in' => 1800], $redacted->json);
        $this->assertStringNotContainsString('secret-token', $redacted->rawBody);
        $this->assertSame($redacted->json, json_decode($redacted->rawBody, true));
        $this->assertSame('secret-token', $response->json['access_token'] ?? null, 'Returned response must not be modified');
    }

    public function testResponseWithoutAccessTokenIsLoggedAsIs(): void
    {
        $response = new Response('{"id":123}');
        $response->statusCode = '200';
        $response->json = ['id' => 123];

        $this->assertSame($response, $this->redactResponse($response));
    }

    public function testLoggerIsAccessible(): void
    {
        $logger = new \GoPay\Http\Log\NullLogger();

        $this->assertSame($logger, (new JsonBrowser($logger, 5))->getLogger());
    }

    /**
     * Successful responses cannot be produced offline (Guzzle client is created internally),
     * so the response redaction is called directly.
     */
    private function redactResponse(Response $response): Response
    {
        $method = new \ReflectionMethod(JsonBrowser::class, 'redactResponse');
        $redacted = $method->invoke(new JsonBrowser(new \GoPay\Http\Log\NullLogger(), 5), $response);
        $this->assertInstanceOf(Response::class, $redacted);
        return $redacted;
    }

    private function createUnreachableRequest(): Request
    {
        // Unsupported scheme fails before any connection is made
        $request = new Request('unsupported://localhost/api/payments/payment/123');
        $request->method = RequestMethods::POST;
        $request->body = 'amount=100';
        return $request;
    }

    /**
     * @return Logger&object{logged: list<array{Request, Response}>}
     */
    private function createRecordingLogger(): Logger
    {
        return new class implements Logger {
            /** @var list<array{Request, Response}> */
            public array $logged = [];

            public function logHttpCommunication(Request $request, Response $response)
            {
                $this->logged[] = [$request, $response];
            }

            public function log(string $message) {}
        };
    }
}
