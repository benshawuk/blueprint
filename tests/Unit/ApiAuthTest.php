<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Middleware\ApiAuth;
use ReflectionMethod;
use ReflectionProperty;

/**
 * API Authentication Middleware Unit Tests
 * Tests API key hashing (Fix 05) and IP whitelist / trusted proxy logic (Fix 06)
 *
 * @covers \App\Middleware\ApiAuth
 */
class ApiAuthTest extends TestCase
{
    private $testApiKeyId;
    private $rawApiKey;
    private $originalServer;

    protected function setUp(): void
    {
        parent::setUp();

        // Save original $_SERVER so we can restore it in tearDown
        $this->originalServer = $_SERVER;

        // Ensure api_keys table exists
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `api_keys` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `client_name` varchar(100) NOT NULL,
              `key_name` varchar(100) NOT NULL,
              `api_key` varchar(64) NOT NULL,
              `enabled` tinyint(1) NOT NULL DEFAULT 1,
              `ip_whitelist` text DEFAULT NULL,
              `rate_limit` int(11) NOT NULL DEFAULT 1000,
              `permissions` longtext DEFAULT NULL,
              `expires_at` datetime DEFAULT NULL,
              `last_used_at` datetime DEFAULT NULL,
              `usage_count` int(11) NOT NULL DEFAULT 0,
              `created_at` datetime NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              UNIQUE KEY `idx_api_key` (`api_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->execute();

        // Generate a raw API key and store its SHA-256 hash
        $this->rawApiKey = bin2hex(random_bytes(32)); // 64-char hex string
        $hashedKey = hash('sha256', $this->rawApiKey);

        $this->db->query("
            INSERT INTO api_keys
            (client_name, key_name, api_key, enabled, rate_limit, created_at)
            VALUES
            ('ApiAuth Test Client', 'Test Auth Key', :api_key, 1, 1000, NOW())
        ");
        $this->db->bind(':api_key', $hashedKey);

        $result = $this->db->execute();
        if (!$result) {
            throw new \Exception("Failed to create test API key: " . ($this->db->error ?? 'Unknown error'));
        }

        $this->testApiKeyId = $this->db->lastInsertId();
    }

    protected function tearDown(): void
    {
        // Restore original $_SERVER
        $_SERVER = $this->originalServer;

        // Clean up test API key
        $this->db->query("DELETE FROM api_keys WHERE id = :id");
        $this->db->bind(':id', $this->testApiKeyId);
        $this->db->execute();

        parent::tearDown();
    }

    /**
     * Helper: invoke a private method on an ApiAuth instance via reflection
     *
     * @param ApiAuth $instance
     * @param string $methodName
     * @param array $args
     * @return mixed
     */
    private function invokePrivateMethod(ApiAuth $instance, string $methodName, array $args = [])
    {
        $method = new ReflectionMethod(ApiAuth::class, $methodName);
        return $method->invoke($instance, ...$args);
    }

    // ---------------------------------------------------------------
    // API Key Hashing Tests (Fix 05)
    // ---------------------------------------------------------------

    /**
     * Test that a valid raw API key is accepted when the stored value
     * is its SHA-256 hash.
     */
    public function testValidApiKeyIsAccepted(): void
    {
        $auth = new ApiAuth();

        $result = $this->invokePrivateMethod($auth, 'validateApiKey', [$this->rawApiKey]);

        $this->assertNotFalse($result, 'validateApiKey should return a truthy result for a valid raw key');
        $this->assertIsObject($result, 'validateApiKey should return an object on success');
        $this->assertEquals('ApiAuth Test Client', $result->client->name, 'Returned client name should match the stored record');
        $this->assertEquals('Test Auth Key', $result->key_info->key_name, 'Returned key_name should match the stored record');
    }

    /**
     * Test that an invalid / non-existent API key is rejected.
     */
    public function testInvalidApiKeyIsRejected(): void
    {
        $auth = new ApiAuth();

        // Use a completely random key that was never stored
        $bogusKey = bin2hex(random_bytes(32));

        $result = $this->invokePrivateMethod($auth, 'validateApiKey', [$bogusKey]);

        $this->assertFalse($result, 'validateApiKey should return false for an unknown key');
    }

    /**
     * Test that passing the hash directly (instead of the raw key) fails,
     * proving the system hashes before comparing.
     */
    public function testApiKeyComparisonIsHashBased(): void
    {
        $auth = new ApiAuth();

        // The stored value IS hash('sha256', $this->rawApiKey).
        // If we pass that hash as the "key", the system will hash it again,
        // producing hash(hash(rawKey)), which won't match.
        $storedHash = hash('sha256', $this->rawApiKey);

        $result = $this->invokePrivateMethod($auth, 'validateApiKey', [$storedHash]);

        $this->assertFalse($result, 'Passing the stored hash directly should fail because the system hashes the input before comparing');
    }

    // ---------------------------------------------------------------
    // IP Whitelist / Trusted Proxy Tests (Fix 06)
    // ---------------------------------------------------------------

    /**
     * Test that getClientIp returns REMOTE_ADDR when it is NOT a trusted proxy,
     * even if X-Forwarded-For is set.
     */
    public function testGetClientIpUsesRemoteAddr(): void
    {
        $auth = new ApiAuth();

        // Set REMOTE_ADDR to a public IP (not in trusted proxy list)
        $_SERVER['REMOTE_ADDR'] = '203.0.113.50';
        // Set X-Forwarded-For to a different IP
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.10';

        $ip = $this->invokePrivateMethod($auth, 'getClientIp');

        $this->assertEquals('203.0.113.50', $ip, 'getClientIp should return REMOTE_ADDR when it is not a trusted proxy');
    }

    /**
     * Test that getClientIp trusts X-Forwarded-For when REMOTE_ADDR is a
     * trusted proxy (127.0.0.1).
     */
    public function testGetClientIpTrustsForwardedForFromProxy(): void
    {
        $auth = new ApiAuth();

        // 127.0.0.1 is in the trusted proxy list
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.10';

        $ip = $this->invokePrivateMethod($auth, 'getClientIp');

        $this->assertEquals('198.51.100.10', $ip, 'getClientIp should return the forwarded IP when REMOTE_ADDR is a trusted proxy');
    }

    /**
     * Test ipInCidr with various IP/CIDR combinations.
     */
    public function testIpInCidrMatchesCorrectly(): void
    {
        $auth = new ApiAuth();

        // 10.0.0.1 should match 10.0.0.0/8
        $this->assertTrue(
            $this->invokePrivateMethod($auth, 'ipInCidr', ['10.0.0.1', '10.0.0.0/8']),
            '10.0.0.1 should match 10.0.0.0/8'
        );

        // 192.168.1.1 should match 192.168.0.0/16
        $this->assertTrue(
            $this->invokePrivateMethod($auth, 'ipInCidr', ['192.168.1.1', '192.168.0.0/16']),
            '192.168.1.1 should match 192.168.0.0/16'
        );

        // 8.8.8.8 should NOT match 10.0.0.0/8
        $this->assertFalse(
            $this->invokePrivateMethod($auth, 'ipInCidr', ['8.8.8.8', '10.0.0.0/8']),
            '8.8.8.8 should NOT match 10.0.0.0/8'
        );
    }

    /**
     * Test that getClientIp correctly walks the X-Forwarded-For chain
     * from right to left and returns the rightmost untrusted IP.
     * Uses reflection to add 10.0.0.0/8 as a trusted proxy for chain-walking test.
     */
    public function testGetClientIpHandlesMultipleForwardedIps(): void
    {
        $auth = new ApiAuth();

        // Add RFC 1918 CIDR to trusted proxies via reflection (simulates TRUSTED_PROXIES config)
        $prop = new ReflectionProperty(ApiAuth::class, 'trustedProxies');
        $prop->setValue($auth, ['127.0.0.1', '::1', '10.0.0.0/8']);

        // REMOTE_ADDR is a trusted proxy
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        // X-Forwarded-For contains: public IP, private (trusted) IP, loopback (trusted)
        // The chain is: client (203.0.113.1), proxy1 (10.0.0.1), proxy2 (127.0.0.1)
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '203.0.113.1, 10.0.0.1, 127.0.0.1';

        $ip = $this->invokePrivateMethod($auth, 'getClientIp');

        // Walking from right:
        //   127.0.0.1 -> trusted (exact match), skip
        //   10.0.0.1  -> trusted (matches 10.0.0.0/8 CIDR), skip
        //   203.0.113.1 -> NOT trusted, return this
        $this->assertEquals('203.0.113.1', $ip, 'getClientIp should return the rightmost untrusted IP from X-Forwarded-For');
    }
}
