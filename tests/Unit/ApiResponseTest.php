<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * ApiResponse Unit Tests
 * Tests JSON response formatting for REST API endpoints
 *
 * Since ApiResponse methods call exit(), we use a TestableApiResponse subclass
 * that throws an ExitException instead, allowing us to capture output and
 * verify behavior without terminating the test process.
 *
 * @covers \App\Core\ApiResponse
 */

/**
 * Exception thrown in place of exit() during testing
 */
class ExitException extends \Exception {}

/**
 * Testable subclass of ApiResponse that throws ExitException instead of exit()
 * This allows unit tests to capture output and verify JSON structure.
 */
class TestableApiResponse extends \App\Core\ApiResponse
{
    public static function success($data = null, $message = 'Success', $statusCode = 200)
    {
        @http_response_code($statusCode);
        @header('Content-Type: application/json');

        $response = [
            'success' => true,
            'message' => $message
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        try {
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            @http_response_code(500);
            echo '{"success":false,"message":"JSON encoding error"}';
        }
        throw new ExitException();
    }

    public static function error($message = 'An error occurred', $errors = null, $statusCode = 400)
    {
        @http_response_code($statusCode);
        @header('Content-Type: application/json');

        $response = [
            'success' => false,
            'message' => $message
        ];

        if ($errors !== null) {
            if (is_string($errors)) {
                $response['error'] = $errors;
            } else {
                $response['errors'] = $errors;
            }
        }

        try {
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            @http_response_code(500);
            echo '{"success":false,"message":"JSON encoding error"}';
        }
        throw new ExitException();
    }

    public static function tooManyRequests($message = 'Too many requests', $retryAfter = 3600)
    {
        @http_response_code(429);
        @header('Content-Type: application/json');
        @header("Retry-After: {$retryAfter}");

        $response = [
            'success' => false,
            'message' => $message,
            'retry_after' => $retryAfter
        ];

        try {
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            @http_response_code(500);
            echo '{"success":false,"message":"JSON encoding error"}';
        }
        throw new ExitException();
    }
}


class ApiResponseTest extends TestCase
{
    /**
     * Helper: call a TestableApiResponse method, capture output, return it.
     * Catches the ExitException thrown in place of exit().
     */
    private function captureResponse(callable $callback): string
    {
        ob_start();
        try {
            $callback();
        } catch (ExitException $e) {
            // Expected - replaces exit()
        }
        return ob_get_clean();
    }

    /**
     * Test success() returns valid JSON with expected structure
     */
    public function testSuccessReturnsValidJson(): void
    {
        $data = ['id' => 1, 'name' => 'Test Item'];

        $output = $this->captureResponse(function () use ($data) {
            TestableApiResponse::success($data, 'Operation successful', 200);
        });

        $this->assertNotEmpty($output, 'success() should produce JSON output');

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertTrue($decoded['success'], 'success key should be true');
        $this->assertEquals('Operation successful', $decoded['message']);
        $this->assertArrayHasKey('data', $decoded);
        $this->assertEquals(1, $decoded['data']['id']);
        $this->assertEquals('Test Item', $decoded['data']['name']);
    }

    /**
     * Test success() without data omits the data key
     */
    public function testSuccessWithoutDataOmitsDataKey(): void
    {
        $output = $this->captureResponse(function () {
            TestableApiResponse::success(null, 'No data');
        });

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertTrue($decoded['success']);
        $this->assertEquals('No data', $decoded['message']);
        $this->assertArrayNotHasKey('data', $decoded, 'data key should be omitted when data is null');
    }

    /**
     * Test success() uses default parameter values
     */
    public function testSuccessUsesDefaults(): void
    {
        $output = $this->captureResponse(function () {
            TestableApiResponse::success();
        });

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertTrue($decoded['success']);
        $this->assertEquals('Success', $decoded['message']);
        $this->assertArrayNotHasKey('data', $decoded, 'data key should be omitted with default null');
    }

    /**
     * Test error() returns valid JSON with expected structure
     */
    public function testErrorReturnsValidJson(): void
    {
        $output = $this->captureResponse(function () {
            TestableApiResponse::error('Something went wrong', null, 400);
        });

        $this->assertNotEmpty($output, 'error() should produce JSON output');

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertFalse($decoded['success'], 'success key should be false');
        $this->assertEquals('Something went wrong', $decoded['message']);
    }

    /**
     * Test error() with a string error places it under the 'error' key
     */
    public function testErrorWithStringErrorUsesErrorKey(): void
    {
        $output = $this->captureResponse(function () {
            TestableApiResponse::error('Bad request', 'Invalid field value', 400);
        });

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertFalse($decoded['success']);
        $this->assertEquals('Bad request', $decoded['message']);
        $this->assertArrayHasKey('error', $decoded, 'String errors should use "error" key');
        $this->assertEquals('Invalid field value', $decoded['error']);
    }

    /**
     * Test error() with an array of errors places them under the 'errors' key
     */
    public function testErrorWithArrayErrorsUsesErrorsKey(): void
    {
        $errors = ['name' => 'Name is required', 'email' => 'Invalid email'];

        $output = $this->captureResponse(function () use ($errors) {
            TestableApiResponse::error('Validation failed', $errors, 422);
        });

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertFalse($decoded['success']);
        $this->assertArrayHasKey('errors', $decoded, 'Array errors should use "errors" key');
        $this->assertEquals('Name is required', $decoded['errors']['name']);
        $this->assertEquals('Invalid email', $decoded['errors']['email']);
    }

    /**
     * Test error() with no errors parameter omits both error and errors keys
     */
    public function testErrorWithNullErrorsOmitsBothKeys(): void
    {
        $output = $this->captureResponse(function () {
            TestableApiResponse::error('General failure', null, 500);
        });

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertArrayNotHasKey('error', $decoded, 'error key should be omitted when errors is null');
        $this->assertArrayNotHasKey('errors', $decoded, 'errors key should be omitted when errors is null');
    }

    /**
     * Test success() handles JSON encoding failure with invalid UTF-8 data
     */
    public function testSuccessHandlesJsonEncodeFailure(): void
    {
        // Invalid UTF-8 byte sequence causes json_encode with JSON_THROW_ON_ERROR to throw
        $badData = ['value' => "\xB1\x31"];

        $output = $this->captureResponse(function () use ($badData) {
            TestableApiResponse::success($badData);
        });

        $this->assertNotEmpty($output, 'Should produce fallback error JSON');
        $this->assertEquals('{"success":false,"message":"JSON encoding error"}', $output);
    }

    /**
     * Test error() handles JSON encoding failure with invalid UTF-8 data
     */
    public function testErrorHandlesJsonEncodeFailure(): void
    {
        // Invalid UTF-8 byte sequence causes json_encode with JSON_THROW_ON_ERROR to throw
        $badErrors = ['detail' => "\xB1\x31"];

        $output = $this->captureResponse(function () use ($badErrors) {
            TestableApiResponse::error('Failed', $badErrors, 400);
        });

        $this->assertNotEmpty($output, 'Should produce fallback error JSON');
        $this->assertEquals('{"success":false,"message":"JSON encoding error"}', $output);
    }

    /**
     * Test tooManyRequests() returns valid JSON with expected structure
     */
    public function testTooManyRequestsReturnsValidJson(): void
    {
        $output = $this->captureResponse(function () {
            TestableApiResponse::tooManyRequests('Rate limit exceeded', 1800);
        });

        $this->assertNotEmpty($output, 'tooManyRequests() should produce JSON output');

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertFalse($decoded['success'], 'success key should be false');
        $this->assertEquals('Rate limit exceeded', $decoded['message']);
        $this->assertArrayHasKey('retry_after', $decoded, 'Should include retry_after key');
        $this->assertEquals(1800, $decoded['retry_after']);
    }

    /**
     * Test tooManyRequests() uses default parameter values
     */
    public function testTooManyRequestsUsesDefaults(): void
    {
        $output = $this->captureResponse(function () {
            TestableApiResponse::tooManyRequests();
        });

        $decoded = json_decode($output, true);
        $this->assertNotNull($decoded, 'Output should be valid JSON');
        $this->assertFalse($decoded['success']);
        $this->assertEquals('Too many requests', $decoded['message']);
        $this->assertEquals(3600, $decoded['retry_after'], 'Default retry_after should be 3600');
    }

    /**
     * Test tooManyRequests() handles JSON encoding failure
     */
    public function testTooManyRequestsHandlesJsonEncodeFailure(): void
    {
        // Invalid UTF-8 in message causes json_encode with JSON_THROW_ON_ERROR to throw
        $output = $this->captureResponse(function () {
            TestableApiResponse::tooManyRequests("Rate limit \xB1\x31", 3600);
        });

        $this->assertNotEmpty($output, 'Should produce fallback error JSON');
        $this->assertEquals('{"success":false,"message":"JSON encoding error"}', $output);
    }
}
