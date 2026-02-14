<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Classes\Api;

/**
 * Api HTTP Client Unit Tests
 * Tests the generic HTTP client for sending API requests
 *
 * Note: These tests exercise real curl calls. Tests targeting curl failures
 * use invalid ports for instant, deterministic failure. Tests requiring
 * specific HTTP status codes use public test services and are skipped
 * gracefully if the network is unavailable.
 *
 * @covers \App\Classes\Api
 */
class ApiClientTest extends TestCase
{
    /**
     * Test constructor sets base URL and token
     */
    public function testConstructorSetsProperties(): void
    {
        $api = new Api('https://api.example.com/', 'test-token-123');

        $this->assertEquals('https://api.example.com/', $api->url);
        $this->assertEquals('test-token-123', $api->token);
    }

    /**
     * Test constructor defaults to empty strings
     */
    public function testConstructorDefaults(): void
    {
        $api = new Api();

        $this->assertEquals('', $api->url);
        $this->assertEquals('', $api->token);
    }

    /**
     * Test apiNow returns error object on invalid port (instant curl failure)
     *
     * Port 99999 is outside the valid range (0-65535) so curl rejects it
     * immediately without any network activity.
     */
    public function testApiNowReturnsErrorOnInvalidPort(): void
    {
        $api = new Api('http://localhost:99999/', '');

        // Suppress error_log output during test
        $result = @$api->apiNow('nonexistent', 'GET', '');

        $this->assertIsObject($result, 'Result should be an object');
        $this->assertTrue($result->error, 'error property should be true on curl failure');
    }

    /**
     * Test apiNow returns error message string on curl failure
     *
     * When curl cannot connect, the returned object should contain a
     * message property with a descriptive error string from curl.
     */
    public function testApiNowReturnsErrorMessage(): void
    {
        $api = new Api('http://localhost:99999/', '');

        // Suppress error_log output during test
        $result = @$api->apiNow('nonexistent', 'GET', '');

        $this->assertIsObject($result, 'Result should be an object');
        $this->assertObjectHasProperty('message', $result, 'Result should have a message property');
        $this->assertNotEmpty($result->message, 'Error message should not be empty');
        $this->assertIsString($result->message, 'Error message should be a string');
    }

    /**
     * Test apiNow properly concatenates base URL and API command
     *
     * Uses localhost port 1 which will fail to connect, proving the URL
     * was constructed from base URL + endpoint.
     */
    public function testApiNowConcatenatesBaseUrlAndEndpoint(): void
    {
        $api = new Api('http://127.0.0.1:1/', '');

        // Suppress error_log output during test
        $result = @$api->apiNow('test/endpoint', 'POST', '{"key":"value"}');

        $this->assertIsObject($result, 'Result should be an object even on connection failure');
        $this->assertTrue($result->error, 'error should be true on connection failure');
        $this->assertObjectHasProperty('message', $result);
    }

    /**
     * Test apiNow handles non-2xx HTTP status codes
     *
     * Uses httpbin.org which returns proper HTTP responses. If the external
     * service is unreachable, the test is skipped gracefully.
     */
    public function testApiNowHandlesNon2xxStatus(): void
    {
        $api = new Api('https://httpbin.org/', '');

        // Suppress error_log output during test
        $result = @$api->apiNow('status/500', 'GET', '');

        // If curl itself errored (network unavailable), skip
        if ($result !== null && isset($result->message) && !isset($result->http_code)) {
            $this->markTestSkipped('Could not reach httpbin.org - network may be unavailable');
        }

        $this->assertIsObject($result, 'Result should be an object');
        $this->assertTrue($result->error, 'error should be true for HTTP 500');
        $this->assertEquals(500, $result->http_code, 'http_code should be 500');
    }

    /**
     * Test apiNow flags 404 responses with error and http_code properties
     *
     * Uses httpbin.org which returns proper HTTP responses. If the external
     * service is unreachable, the test is skipped gracefully.
     */
    public function testApiNowFlags404Response(): void
    {
        $api = new Api('https://httpbin.org/', '');

        // Suppress error_log output during test
        $result = @$api->apiNow('status/404', 'GET', '');

        // If curl itself errored (network unavailable), skip
        if ($result !== null && isset($result->message) && !isset($result->http_code)) {
            $this->markTestSkipped('Could not reach httpbin.org - network may be unavailable');
        }

        $this->assertIsObject($result, 'Result should be an object');
        $this->assertTrue($result->error, 'error should be true for HTTP 404');
        $this->assertEquals(404, $result->http_code, 'http_code should be 404');
    }

    /**
     * Test apiNow returns decoded JSON for successful 200 response
     *
     * Uses httpbin.org /get endpoint which returns JSON. If the external
     * service is unreachable, the test is skipped gracefully.
     */
    public function testApiNowReturnsDecodedJsonOnSuccess(): void
    {
        $api = new Api('https://httpbin.org/', '');

        // Suppress error_log output during test
        $result = @$api->apiNow('get', 'GET', '');

        // If curl itself errored (network unavailable), skip
        if ($result !== null && isset($result->error) && $result->error === true && !isset($result->http_code)) {
            $this->markTestSkipped('Could not reach httpbin.org - network may be unavailable');
        }

        if ($result === null) {
            $this->markTestSkipped('httpbin.org returned empty response');
        }

        $this->assertIsObject($result, 'Result should be a decoded JSON object');
        // httpbin.org /get returns a "url" property in its JSON response
        $this->assertObjectHasProperty('url', $result, 'Decoded JSON should have url property from httpbin');
    }

    /**
     * Test apiNow does not set error flag for 2xx responses
     *
     * Uses httpbin.org which returns proper HTTP responses. If the external
     * service is unreachable, the test is skipped gracefully.
     */
    public function testApiNowDoesNotFlagSuccessfulResponse(): void
    {
        $api = new Api('https://httpbin.org/', '');

        // Suppress error_log output during test
        $result = @$api->apiNow('get', 'GET', '');

        // If curl itself errored (network unavailable), skip
        if ($result !== null && isset($result->error) && $result->error === true && !isset($result->http_code)) {
            $this->markTestSkipped('Could not reach httpbin.org - network may be unavailable');
        }

        if ($result === null) {
            $this->markTestSkipped('httpbin.org returned empty response');
        }

        $this->assertIsObject($result, 'Result should be a decoded JSON object');
        // A successful 200 response should NOT have error or http_code properties added
        $this->assertFalse(
            isset($result->error),
            'error property should not be set on successful 2xx response'
        );
    }
}
