<?php

namespace GoPay\Http;

use GoPay\Http\Log\Logger;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ClientException;

class JsonBrowser
{
    private Logger $logger;
    /** @var int|float passed to Guzzle as is */
    private $timeout;

    /**
     * @param int|float $timeoutInSeconds
     */
    public function __construct(Logger $l, $timeoutInSeconds)
    {
        $this->logger = $l;
        $this->timeout = $timeoutInSeconds;
    }

    /**
     * Never throws, errors are converted to Response (status 500 for non-HTTP errors).
     * Logger receives redacted copies without credentials, see logCommunication().
     *
     * @return Response
     */
    public function send(Request $r)
    {
        try {
            // Legacy Guzzle 5 API, unreachable with the required Guzzle 7/8
            if (class_exists('\GuzzleHttp\Message\Request')) {
                $client = new GuzzleClient();
                $guzzRequest = $client->createRequest($r->method, $r->url); // @phpstan-ignore method.notFound
                $guzzRequest->setHeaders($r->headers);
                $guzzRequest->setBody(\GuzzleHttp\Stream\Stream::factory($r->body)); // @phpstan-ignore class.notFound
            } else {
                $client = new GuzzleClient(['timeout' => $this->timeout]);
                // Body is false only when JSON encoding fails, an empty body is sent then
                // (guzzlehttp/psr7 3 rejects a bool body, 2 cast it to an empty string)
                $body = $r->body === false ? '' : $r->body;
                $guzzRequest = new \GuzzleHttp\Psr7\Request($r->method, $r->url, $r->headers, $body);
            }
            $guzzResponse = $client->send($guzzRequest);
            $response = new Response((string) $guzzResponse->getBody());
            $response->statusCode = (string) $guzzResponse->getStatusCode();
            $response->json = json_decode((string) $response, true);
            $this->logCommunication($r, $response);
            return $response;
        } catch (ClientException $e) {
            // ClientException always has a response (Guzzle 7 and 8), hasResponse() was removed in Guzzle 8
            $body = (string) $e->getResponse()->getBody();
            $response = new Response($body);
            $response->json = json_decode($body, true);
            $response->statusCode = $e->getCode();
            $this->logCommunication($r, $response);
            return $response;
        } catch (\Exception $ex) {
            $response = new Response($ex->getMessage());
            $response->statusCode = 500;
            $response->json = json_decode('{}', true);
            $this->logCommunication($r, $response);
            return $response;
        }
    }

    /**
     * Logger never receives credentials: the Authorization header value is masked (scheme is kept,
     * e.g. "Bearer ***") and access_token in the response is masked. Sent request and returned
     * response are not modified.
     */
    private function logCommunication(Request $request, Response $response): void
    {
        $this->logger->logHttpCommunication($this->redactRequest($request), $this->redactResponse($response));
    }

    private function redactRequest(Request $request): Request
    {
        $redacted = clone $request;
        foreach ($redacted->headers as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $parts = explode(' ', trim($value), 2);
                $redacted->headers[$name] = count($parts) === 2 ? "{$parts[0]} ***" : '***';
            }
        }
        return $redacted;
    }

    private function redactResponse(Response $response): Response
    {
        if (!is_array($response->json) || !array_key_exists('access_token', $response->json)) {
            return $response;
        }
        $json = $response->json;
        $json['access_token'] = '***';
        $redacted = new Response((string) json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $redacted->statusCode = $response->statusCode;
        $redacted->json = $json;
        return $redacted;
    }

    /**
     * @return Logger
     */
    public function getLogger(): Logger
    {
        return $this->logger;
    }
}
