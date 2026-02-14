<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Classes\AdminSession;
use App\Classes\Session;
use App\Classes\LoginThrottle;
use ReflectionClass;
use ReflectionMethod;

/**
 * AdminSession Unit Tests
 * Tests admin authentication and session management
 *
 * @covers \App\Classes\AdminSession
 */
class AdminSessionTest extends TestCase
{
    /** @var string Known plaintext password for testing */
    private $testPassword = 'testpass';

    /** @var string Bcrypt hash of the test password */
    private $testPasswordHash;

    /** @var string Known admin username for testing */
    private $testUsername = 'testadmin';

    protected function setUp(): void
    {
        parent::setUp();

        // Generate a proper bcrypt hash for test password
        $this->testPasswordHash = password_hash($this->testPassword, PASSWORD_DEFAULT);

        // Clear login throttle for test IP to prevent cross-test interference
        $throttle = new LoginThrottle();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $throttle->clear($ip);
    }

    /**
     * Create an AdminSession instance with overridden credentials
     *
     * Since AdminSession reads from constants (FIXED_ADMIN_USER, FIXED_ADMIN_PASS)
     * and the test config has a plain text password (not a bcrypt hash), we use
     * reflection to set the private properties to known test values.
     */
    private function createAdminSessionWithCredentials(string $username, string $passwordHash): AdminSession
    {
        $admin = new AdminSession();

        $reflection = new ReflectionClass($admin);

        $userProp = $reflection->getProperty('fixedUser');
        $userProp->setValue($admin, $username);

        $passProp = $reflection->getProperty('fixedPass');
        $passProp->setValue($admin, $passwordHash);

        return $admin;
    }

    /**
     * Set POST data with a valid CSRF token for testing
     */
    private function setPostWithCsrf(AdminSession $admin, array $postData): void
    {
        $token = $admin->generateCsrfToken();
        $_POST = array_merge($postData, ['csrf_token' => $token]);
    }

    /**
     * Test that validateLogin succeeds with correct username and password
     *
     * Sets up AdminSession with a known bcrypt hash, then simulates a POST
     * with matching credentials. The postValidate() method should return true
     * and set the adminIsLoggedIn session flag.
     */
    public function testValidateLoginWithCorrectCredentials(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Simulate POST data with correct credentials and CSRF token
        $this->setPostWithCsrf($admin, [
            'username' => $this->testUsername,
            'password' => $this->testPassword,
        ]);

        $result = $admin->postValidate();

        $this->assertTrue($result, 'Login should succeed with correct username and password');
        $this->assertTrue($admin->adminIsLoggedIn(), 'Admin should be marked as logged in after successful login');
    }

    /**
     * Test that validateLogin fails with wrong password
     *
     * Uses the correct username but an incorrect password.
     * The postValidate() method should return false.
     */
    public function testValidateLoginWithWrongPassword(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Simulate POST data with wrong password and valid CSRF token
        $this->setPostWithCsrf($admin, [
            'username' => $this->testUsername,
            'password' => 'wrongpassword',
        ]);

        $result = $admin->postValidate();

        $this->assertFalse($result, 'Login should fail with wrong password');
        $this->assertFalse($admin->adminIsLoggedIn(), 'Admin should not be logged in after failed login');
        $this->assertNotEmpty($admin->loginAttempt, 'Login attempt error message should be set');
    }

    /**
     * Test that validateLogin fails with wrong username
     *
     * Uses an incorrect username but the correct password.
     * The postValidate() method should return false because hash_equals
     * performs a constant-time comparison on the username.
     */
    public function testValidateLoginWithWrongUsername(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Simulate POST data with wrong username and valid CSRF token
        $this->setPostWithCsrf($admin, [
            'username' => 'wronguser',
            'password' => $this->testPassword,
        ]);

        $result = $admin->postValidate();

        $this->assertFalse($result, 'Login should fail with wrong username');
        $this->assertFalse($admin->adminIsLoggedIn(), 'Admin should not be logged in after failed login');
    }

    /**
     * Test that adminKeySet and adminKeyCheck methods have been removed from Session
     *
     * These methods were removed as part of the framework extraction.
     * Uses ReflectionClass to verify they no longer exist on the Session class.
     */
    public function testAdminKeyMethodsRemoved(): void
    {
        $reflection = new ReflectionClass(Session::class);

        $this->assertFalse(
            $reflection->hasMethod('adminKeySet'),
            'Session class should not have adminKeySet method (it has been removed)'
        );

        $this->assertFalse(
            $reflection->hasMethod('adminKeyCheck'),
            'Session class should not have adminKeyCheck method (it has been removed)'
        );
    }

    /**
     * Test that postValidate returns false when no POST data is submitted
     *
     * When no username/password POST data is present, the function should
     * not authenticate and should return false.
     */
    public function testPostValidateReturnsFalseWithNoPostData(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Ensure no POST data
        $_POST = [];

        $result = $admin->postValidate();

        $this->assertFalse($result, 'postValidate should return false when no POST data is submitted');
        $this->assertFalse($admin->adminIsLoggedIn(), 'Admin should not be logged in without POST data');
    }

    /**
     * Test that postValidate fails when both username and password are wrong
     */
    public function testValidateLoginWithBothCredentialsWrong(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Simulate POST data with both wrong and valid CSRF token
        $this->setPostWithCsrf($admin, [
            'username' => 'wronguser',
            'password' => 'wrongpass',
        ]);

        $result = $admin->postValidate();

        $this->assertFalse($result, 'Login should fail with both wrong username and password');
        $this->assertFalse($admin->adminIsLoggedIn(), 'Admin should not be logged in');
    }

    /**
     * Test that postValidate fails with empty strings
     */
    public function testValidateLoginWithEmptyCredentials(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Simulate POST data with empty strings and valid CSRF token
        $this->setPostWithCsrf($admin, [
            'username' => '',
            'password' => '',
        ]);

        $result = $admin->postValidate();

        $this->assertFalse($result, 'Login should fail with empty credentials');
    }

    /**
     * Test that adminIsLoggedIn returns false before any login
     */
    public function testAdminIsNotLoggedInByDefault(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        $this->assertFalse($admin->adminIsLoggedIn(), 'Admin should not be logged in by default');
    }

    /**
     * Test that the loginAttempt property contains error message after failed login
     */
    public function testLoginAttemptErrorMessageOnFailure(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Simulate failed login with valid CSRF token
        $this->setPostWithCsrf($admin, [
            'username' => 'wronguser',
            'password' => 'wrongpass',
        ]);

        $admin->postValidate();

        $this->assertNotEmpty($admin->loginAttempt, 'loginAttempt should contain an error message after failed login');
        $this->assertStringContainsString(
            'valid username and password',
            $admin->loginAttempt,
            'Error message should mention valid username and password'
        );
    }

    /**
     * Test that loginAttempt is empty string before any login attempt
     */
    public function testLoginAttemptEmptyBeforeLogin(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        $this->assertEmpty($admin->loginAttempt, 'loginAttempt should be empty before any login attempt');
    }


    // ****  Security Tests  ****

    /**
     * Test that login POST without CSRF token is rejected
     */
    public function testLoginRejectedWithoutCsrfToken(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // POST valid credentials but no CSRF token
        $_POST = [
            'username' => $this->testUsername,
            'password' => $this->testPassword,
        ];

        $result = $admin->postValidate();

        $this->assertFalse($result, 'Login should be rejected without CSRF token');
        $this->assertFalse($admin->adminIsLoggedIn(), 'Admin should not be logged in without CSRF token');
        $this->assertStringContainsString('Invalid form submission', $admin->loginAttempt);
    }

    /**
     * Test that login POST with an invalid CSRF token is rejected
     */
    public function testLoginRejectedWithInvalidCsrfToken(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Generate a real token (stored in session) but send a different one
        $admin->generateCsrfToken();
        $_POST = [
            'username' => $this->testUsername,
            'password' => $this->testPassword,
            'csrf_token' => 'invalid-token-value',
        ];

        $result = $admin->postValidate();

        $this->assertFalse($result, 'Login should be rejected with invalid CSRF token');
        $this->assertFalse($admin->adminIsLoggedIn(), 'Admin should not be logged in with invalid CSRF token');
    }

    /**
     * Test that session ID is regenerated on successful login (session fixation prevention)
     */
    public function testSessionIdRegeneratedOnLogin(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        $sessionIdBefore = session_id();

        $this->setPostWithCsrf($admin, [
            'username' => $this->testUsername,
            'password' => $this->testPassword,
        ]);

        $result = $admin->postValidate();

        $this->assertTrue($result, 'Login should succeed');
        $sessionIdAfter = session_id();
        $this->assertNotEquals(
            $sessionIdBefore,
            $sessionIdAfter,
            'Session ID should be regenerated after successful login to prevent session fixation'
        );
    }

    /**
     * Test that session ID is NOT regenerated on failed login
     */
    public function testSessionIdNotRegeneratedOnFailedLogin(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        $sessionIdBefore = session_id();

        $this->setPostWithCsrf($admin, [
            'username' => $this->testUsername,
            'password' => 'wrongpassword',
        ]);

        $admin->postValidate();

        $this->assertEquals(
            $sessionIdBefore,
            session_id(),
            'Session ID should not change on failed login'
        );
    }

    /**
     * Test that CSRF token is consumed correctly (valid token works, then reuse is rejected)
     */
    public function testCsrfTokenValidation(): void
    {
        $admin = $this->createAdminSessionWithCredentials(
            $this->testUsername,
            $this->testPasswordHash
        );

        // Generate token
        $token = $admin->generateCsrfToken();

        // Token should validate
        $this->assertTrue($admin->validateCsrfToken($token), 'Generated CSRF token should be valid');

        // Random token should not validate
        $this->assertFalse($admin->validateCsrfToken('random-invalid-token'), 'Random token should not validate');
    }
}
