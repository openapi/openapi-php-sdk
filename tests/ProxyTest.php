<?php

declare(strict_types=1);

namespace Tests;

use Openapi\Client;
use Openapi\OauthClient;
use Openapi\Transports\CurlTransport;
use PHPUnit\Framework\TestCase;

final class ProxyTest extends TestCase
{
    // Port 1 is closed, so a request that really goes through the proxy fails
    // while connecting to it. Without a proxy, the .invalid host would fail DNS.
    private const DEAD_PROXY = 'http://127.0.0.1:1';

    public function test_curl_transport_sends_requests_through_proxy(): void
    {
        $transport = new CurlTransport('token', self::DEAD_PROXY);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/127\.0\.0\.1/');
        $transport->request('GET', 'http://openapi-sdk-proxy-test.invalid/ping');
    }

    public function test_client_passes_proxy_to_default_transport(): void
    {
        $client = new Client('token', null, self::DEAD_PROXY);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageMatches('/127\.0\.0\.1/');
        $client->get('http://openapi-sdk-proxy-test.invalid/ping');
    }

    public function test_oauth_client_uses_proxy(): void
    {
        $client = new OauthClient('user', 'key', false, self::DEAD_PROXY);

        $this->expectException(\Openapi\ApiException::class);
        $this->expectExceptionMessageMatches('/127\.0\.0\.1/');
        $client->getScopes();
    }

    public function test_proxy_falls_back_to_environment_variable(): void
    {
        putenv('OPENAPI_PROXY=' . self::DEAD_PROXY);
        try {
            $client = new Client('token');
            $this->expectException(\RuntimeException::class);
            $this->expectExceptionMessageMatches('/127\.0\.0\.1/');
            $client->get('http://openapi-sdk-proxy-test.invalid/ping');
        } finally {
            putenv('OPENAPI_PROXY');
        }
    }
}
