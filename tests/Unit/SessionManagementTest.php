<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Classes\Session;

/**
 * Session Management Test
 * Tests session handling, CSRF tokens, authentication state
 *
 * @covers \App\Classes\Session
 */
class SessionManagementTest extends TestCase
{
    private $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->session = new Session();
    }

    protected function tearDown(): void
    {
        // Clear session after each test
        $_SESSION = [];
        parent::tearDown();
    }

    /**
     * Test session can set and get values
     */
    public function testSessionSetAndGet(): void
    {
        // Set a value
        $this->session->set("test_key", "test_value");

        // Get the value
        $value = $this->session->get("test_key");

        $this->assertEquals("test_value", $value, 'Should return set value');
    }

    /**
     * Test session can unset values
     */
    public function testSessionUnset(): void
    {
        // Set a value
        $this->session->set("test_key", "test_value");

        // Verify it's set
        $value = $this->session->get("test_key");
        $this->assertEquals("test_value", $value, 'Value should be set');

        // Unset it
        $this->session->unset("test_key");

        // Verify it's unset
        $value = $this->session->get("test_key");
        $this->assertNull($value, 'Value should be null after unset');
    }

    /**
     * Test session kill destroys session
     */
    public function testSessionKill(): void
    {
        // Set multiple values
        $this->session->set("key1", "value1");
        $this->session->set("key2", "value2");

        // Kill session
        $this->session->kill();

        // Session should be empty
        $value1 = $this->session->get("key1");
        $this->assertNull($value1, 'Session values should not be accessible after kill');
    }

    /**
     * Test CSRF token generation
     */
    public function testCsrfTokenGeneration(): void
    {
        // Generate token
        $token = $this->session->generateCsrfToken();

        // Verify token is generated
        $this->assertNotEmpty($token, 'Token should not be empty');
        $this->assertIsString($token, 'Token should be string');
        $this->assertEquals(64, strlen($token), 'Token should be 64 characters (32 bytes hex)');

        // Verify token is stored in session
        $storedToken = $this->session->get("csrf_token");
        $this->assertEquals($token, $storedToken, 'Token should be stored in session');
    }

    /**
     * Test CSRF token validation with valid token
     */
    public function testCsrfTokenValidationValid(): void
    {
        // Generate token
        $token = $this->session->generateCsrfToken();

        // Validate token
        $isValid = $this->session->validateCsrfToken($token);

        $this->assertTrue($isValid, 'Valid token should pass validation');
    }

    /**
     * Test CSRF token validation with invalid token
     */
    public function testCsrfTokenValidationInvalid(): void
    {
        // Generate token
        $token = $this->session->generateCsrfToken();

        // Try to validate with wrong token
        $isValid = $this->session->validateCsrfToken("invalid_token");

        $this->assertFalse($isValid, 'Invalid token should fail validation');
    }

    /**
     * Test CSRF token validation with empty token
     */
    public function testCsrfTokenValidationEmpty(): void
    {
        // Don't generate token, try to validate empty
        $isValid = $this->session->validateCsrfToken("");

        $this->assertFalse($isValid, 'Empty token should fail validation');
    }

    /**
     * Test CSRF token validation supports multiple active tokens (multi-tab)
     */
    public function testCsrfTokenValidationRequiresMatch(): void
    {
        // Generate token
        $token1 = $this->session->generateCsrfToken();

        // Generate another token (multi-tab: both should remain valid)
        $token2 = $this->session->generateCsrfToken();

        // Both tokens should be valid (multi-tab support)
        $isValid1 = $this->session->validateCsrfToken($token1);
        $this->assertTrue($isValid1, 'Previous token should still be valid (multi-tab support)');

        // Second token should be valid
        $isValid2 = $this->session->validateCsrfToken($token2);
        $this->assertTrue($isValid2, 'New token should be valid');

        // Random token should still be invalid
        $isValid3 = $this->session->validateCsrfToken('not-a-real-token');
        $this->assertFalse($isValid3, 'Random token should not be valid');
    }
}
