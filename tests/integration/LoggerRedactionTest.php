<?php

namespace GoPay\Tests\Integration;

use GoPay\Http\Log\Logger;
use GoPay\Http\Request;
use GoPay\Http\Response;

use function GoPay\payments;

use PHPUnit\Framework\TestCase;

/**
 * Logger must never receive credentials: client secret (Basic auth of the token request),
 * access token (Bearer auth and token response body).
 */
class LoggerRedactionTest extends TestCase
{
    public function testLoggerDoesNotReceiveCredentials(): void
    {
        $logger = new class implements Logger {
            /** @var list<array{Request, Response}> */
            public array $logged = [];

            public function logHttpCommunication(Request $request, Response $response)
            {
                $this->logged[] = [$request, $response];
            }

            public function log(string $message) {}
        };
        $gopay = payments([
            'goid' => TestUtils::GO_ID,
            'clientId' => TestUtils::CLIENT_ID,
            'clientSecret' => TestUtils::CLIENT_SECRET,
            'gatewayUrl' => 'https://gw.sandbox.gopay.com/api',
        ], ['logger' => $logger]);

        $response = $gopay->getStatus(3178283550);
        $token = $gopay->getAuth()->authorize()->token;

        $this->assertTrue($response->hasSucceed(), "Request failed with status {$response->statusCode}: {$response->rawBody}");
        $this->assertIsString($token);
        $this->assertNotSame('', $token);
        $this->assertCount(2, $logger->logged, 'Token request and payment status request are logged');

        [[$tokenRequest, $tokenResponse], [$statusRequest]] = $logger->logged;
        $this->assertStringEndsWith('/oauth2/token', $tokenRequest->url);
        $this->assertSame('Basic ***', $tokenRequest->headers['Authorization']);
        $this->assertTrue($tokenResponse->hasSucceed());
        $this->assertSame('***', $tokenResponse->json['access_token'] ?? null);
        $this->assertStringContainsString('/payments/payment/3178283550', $statusRequest->url);
        $this->assertSame('Bearer ***', $statusRequest->headers['Authorization']);

        $secrets = [$token, TestUtils::CLIENT_SECRET, base64_encode(TestUtils::CLIENT_ID . ':' . TestUtils::CLIENT_SECRET)];
        foreach ($logger->logged as [$request, $loggedResponse]) {
            $logged = print_r($request, true) . print_r($loggedResponse, true);
            foreach ($secrets as $secret) {
                $this->assertStringNotContainsString($secret, $logged);
            }
        }
    }
}
