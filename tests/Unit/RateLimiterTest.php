<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Core\RateLimiter;

/**
 * Rate Limiter Unit Tests
 * Tests rate limiting functionality for API keys
 *
 * @covers \App\Core\RateLimiter
 */
class RateLimiterTest extends TestCase
{
    private $testApiKeyId;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure rate_limit_log table exists
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `rate_limit_log` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `api_key_id` int(11) DEFAULT NULL,
              `endpoint` varchar(255) DEFAULT NULL,
              `ip_address` varchar(45) DEFAULT NULL,
              `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              KEY `idx_ratelimit` (`api_key_id`, `timestamp`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->execute();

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

        // Create test API key
        $apiKey = bin2hex(random_bytes(32)); // 64-char hex string

        $this->db->query("
            INSERT INTO api_keys
            (client_name, key_name, api_key, enabled, rate_limit, created_at)
            VALUES
            ('Rate Limit Test', 'Test Rate Limit Key', :api_key, 1, 10, NOW())
        ");
        $this->db->bind(':api_key', $apiKey);

        $result = $this->db->execute();
        if (!$result) {
            throw new \Exception("Failed to create test API key: " . ($this->db->error ?? 'Unknown error'));
        }

        $this->testApiKeyId = $this->db->lastInsertId();

        // Clear any existing log entries for this key
        $this->db->query("DELETE FROM rate_limit_log WHERE api_key_id = :api_key_id");
        $this->db->bind(':api_key_id', $this->testApiKeyId);
        $this->db->execute();

        // Clear rate limit cache
        $this->clearRateLimitCache();
    }

    protected function tearDown(): void
    {
        // Clean up log entries
        $this->db->query("DELETE FROM rate_limit_log WHERE api_key_id = :api_key_id");
        $this->db->bind(':api_key_id', $this->testApiKeyId);
        $this->db->execute();

        // Clean up API key
        $this->db->query("DELETE FROM api_keys WHERE id = :id");
        $this->db->bind(':id', $this->testApiKeyId);
        $this->db->execute();

        // Clear rate limit cache
        $this->clearRateLimitCache();

        parent::tearDown();
    }

    /**
     * Clear rate limit cache files
     */
    private function clearRateLimitCache(): void
    {
        $cacheDir = dirname(dirname(__DIR__)) . '/app/cache/ratelimit/';
        $cacheFile = $cacheDir . "key_{$this->testApiKeyId}.cache";
        if (file_exists($cacheFile)) {
            @unlink($cacheFile);
        }
    }

    /**
     * Create a log entry in rate_limit_log
     */
    private function createLogEntry($hoursAgo = 0): void
    {
        if ($hoursAgo == 0) {
            $this->db->query("
                INSERT INTO rate_limit_log
                (api_key_id, endpoint, ip_address, timestamp)
                VALUES
                (:api_key_id, '/api/v1/items', '127.0.0.1', NOW())
            ");
        } else {
            $this->db->query("
                INSERT INTO rate_limit_log
                (api_key_id, endpoint, ip_address, timestamp)
                VALUES
                (:api_key_id, '/api/v1/items', '127.0.0.1', DATE_SUB(NOW(), INTERVAL {$hoursAgo} HOUR))
            ");
        }

        $this->db->bind(':api_key_id', $this->testApiKeyId);

        $result = $this->db->execute();
        if (!$result) {
            throw new \Exception("Failed to create log entry: " . ($this->db->error ?? 'Unknown error'));
        }
    }

    /**
     * Update API key rate limit
     */
    private function setRateLimit($limit): void
    {
        $this->db->query("UPDATE api_keys SET rate_limit = :limit WHERE id = :id");
        $this->db->bind(':limit', $limit);
        $this->db->bind(':id', $this->testApiKeyId);
        $this->db->execute();

        // Clear cache after changing limit
        $this->clearRateLimitCache();
    }

    /**
     * Test rate limiter allows requests when under limit
     */
    public function testRateLimiterAllowsUnderLimit(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 10, create 5 entries
        $this->setRateLimit(10);

        for ($i = 0; $i < 5; $i++) {
            $this->createLogEntry();
        }

        // Clear cache to force DB query
        $this->clearRateLimitCache();

        // Should allow (5 < 10)
        $result = $rateLimiter->check($this->testApiKeyId, 10);
        $this->assertTrue($result, 'Rate limiter should allow requests under the limit');
    }

    /**
     * Test rate limiter blocks requests when at limit
     */
    public function testRateLimiterBlocksAtLimit(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 10, create exactly 10 entries
        $this->setRateLimit(10);

        for ($i = 0; $i < 10; $i++) {
            $this->createLogEntry();
        }

        // Verify entries were created
        $this->db->query("SELECT COUNT(*) as count FROM rate_limit_log WHERE api_key_id = :api_key_id");
        $this->db->bind(':api_key_id', $this->testApiKeyId);
        $totalCount = $this->db->fetchString();
        $this->assertEquals(10, $totalCount, 'All 10 entries should be in database');

        // Clear cache to force DB query
        $this->clearRateLimitCache();

        // Should block (10 >= 10)
        $result = $rateLimiter->check($this->testApiKeyId, 10);
        $this->assertFalse($result, 'Rate limiter should block requests at the limit');
    }

    /**
     * Test rate limiter blocks requests when over limit
     */
    public function testRateLimiterBlocksOverLimit(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 5, create 10 entries
        $this->setRateLimit(5);

        for ($i = 0; $i < 10; $i++) {
            $this->createLogEntry();
        }

        // Clear cache to force DB query
        $this->clearRateLimitCache();

        // Should block (10 > 5)
        $result = $rateLimiter->check($this->testApiKeyId, 5);
        $this->assertFalse($result, 'Rate limiter should block requests over the limit');
    }

    /**
     * Test rate limiter is disabled when limit is 0
     */
    public function testRateLimiterDisabledWhenZero(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 0 (disabled)
        $this->setRateLimit(0);

        // Create many entries
        for ($i = 0; $i < 100; $i++) {
            $this->createLogEntry();
        }

        // Should always allow (limit is 0 = disabled)
        $result = $rateLimiter->check($this->testApiKeyId, 0);
        $this->assertTrue($result, 'Rate limiter should allow when limit is 0 (disabled)');
    }

    /**
     * Test rate limiter is disabled when limit is NULL
     */
    public function testRateLimiterDisabledWhenNull(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to NULL (disabled)
        $this->db->query("UPDATE api_keys SET rate_limit = NULL WHERE id = :id");
        $this->db->bind(':id', $this->testApiKeyId);
        $this->db->execute();

        // Create many entries
        for ($i = 0; $i < 100; $i++) {
            $this->createLogEntry();
        }

        // Should always allow (limit is NULL = disabled)
        $result = $rateLimiter->check($this->testApiKeyId, null);
        $this->assertTrue($result, 'Rate limiter should allow when limit is NULL (disabled)');
    }

    /**
     * Test rate limiter only counts entries from last hour
     */
    public function testRateLimiterOnlyCountsLastHour(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 5
        $this->setRateLimit(5);

        // Create 10 entries from 2 hours ago (shouldn't count)
        for ($i = 0; $i < 10; $i++) {
            $this->createLogEntry(2);
        }

        // Create 3 entries from now (should count)
        for ($i = 0; $i < 3; $i++) {
            $this->createLogEntry();
        }

        // Clear cache to force DB query
        $this->clearRateLimitCache();

        // Should allow (3 < 5, old entries don't count)
        $result = $rateLimiter->check($this->testApiKeyId, 5);
        $this->assertTrue($result, 'Rate limiter should only count entries from last hour');
    }

    /**
     * Test rate limiter handles entries at boundary (just under 1 hour)
     */
    public function testRateLimiterHandlesBoundaryEntries(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 3
        $this->setRateLimit(3);

        // Create entry 59 minutes ago (should count)
        $timestamp59min = date('Y-m-d H:i:s', strtotime('-59 minutes'));
        $this->db->query("
            INSERT INTO rate_limit_log
            (api_key_id, endpoint, ip_address, timestamp)
            VALUES
            (:api_key_id, '/api/v1/items', '127.0.0.1', :timestamp)
        ");
        $this->db->bind(':api_key_id', $this->testApiKeyId);
        $this->db->bind(':timestamp', $timestamp59min);
        $this->db->execute();

        // Create entry 61 minutes ago (shouldn't count)
        $timestamp61min = date('Y-m-d H:i:s', strtotime('-61 minutes'));
        $this->db->query("
            INSERT INTO rate_limit_log
            (api_key_id, endpoint, ip_address, timestamp)
            VALUES
            (:api_key_id, '/api/v1/items', '127.0.0.1', :timestamp)
        ");
        $this->db->bind(':api_key_id', $this->testApiKeyId);
        $this->db->bind(':timestamp', $timestamp61min);
        $this->db->execute();

        // Clear cache to force DB query
        $this->clearRateLimitCache();

        // Should allow (1 < 3, only 59-minute entry counts)
        $result = $rateLimiter->check($this->testApiKeyId, 3);
        $this->assertTrue($result, 'Rate limiter should handle boundary entries correctly');
    }

    /**
     * Test rate limiter uses cache to reduce DB queries
     */
    public function testRateLimiterUsesCache(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 10
        $this->setRateLimit(10);

        // Create 5 entries
        for ($i = 0; $i < 5; $i++) {
            $this->createLogEntry();
        }

        // First check - should query DB and cache result
        $this->clearRateLimitCache();
        $result1 = $rateLimiter->check($this->testApiKeyId, 10);
        $this->assertTrue($result1);

        // Verify cache file was created
        $cacheDir = dirname(dirname(__DIR__)) . '/app/cache/ratelimit/';
        $cacheFile = $cacheDir . "key_{$this->testApiKeyId}.cache";
        $this->assertFileExists($cacheFile, 'Cache file should be created after first check');

        // Second check within cache TTL - should use cache (no new DB query needed)
        for ($i = 0; $i < 10; $i++) {
            $this->createLogEntry();
        }

        // Should still return true (using cached count of 5, not 15)
        $result2 = $rateLimiter->check($this->testApiKeyId, 10);
        $this->assertTrue($result2, 'Rate limiter should use cached count within TTL');
    }

    /**
     * Test rate limiter fails open on database error
     */
    public function testRateLimiterFailsOpenOnError(): void
    {
        $rateLimiter = new RateLimiter();

        // Use invalid API key ID (should cause error)
        $invalidKeyId = 999999;

        // Should return true (fail open) even if DB query fails
        $result = $rateLimiter->check($invalidKeyId, 10);

        // Rate limiter should fail open (allow request) on errors
        $this->assertTrue($result, 'Rate limiter should fail open (allow) on errors');
    }

    /**
     * Test getCurrentCount returns accurate count
     */
    public function testGetCurrentCountReturnsAccurateCount(): void
    {
        $rateLimiter = new RateLimiter();

        // Create exactly 7 entries
        for ($i = 0; $i < 7; $i++) {
            $this->createLogEntry();
        }

        // getCurrentCount should return 7 (bypasses cache)
        $count = $rateLimiter->getCurrentCount($this->testApiKeyId);
        $this->assertEquals(7, $count, 'getCurrentCount should return accurate count');
    }

    /**
     * Test rate limiter with multiple keys independently
     */
    public function testRateLimiterMultipleKeysIndependent(): void
    {
        $rateLimiter = new RateLimiter();

        // Create second API key
        $apiKey2 = bin2hex(random_bytes(32));
        $this->db->query("
            INSERT INTO api_keys
            (client_name, key_name, api_key, enabled, rate_limit, created_at)
            VALUES
            ('Rate Limit Test 2', 'Test Key 2', :api_key, 1, 5, NOW())
        ");
        $this->db->bind(':api_key', $apiKey2);
        $this->db->execute();
        $keyId2 = $this->db->lastInsertId();

        try {
            // Set first key limit to 10, second to 5
            $this->setRateLimit(10);

            // Create 8 entries for key 1
            for ($i = 0; $i < 8; $i++) {
                $this->db->query("
                    INSERT INTO rate_limit_log
                    (api_key_id, endpoint, ip_address, timestamp)
                    VALUES
                    (:api_key_id, '/api/v1/items', '127.0.0.1', NOW())
                ");
                $this->db->bind(':api_key_id', $this->testApiKeyId);
                $this->db->execute();
            }

            // Create 3 entries for key 2
            for ($i = 0; $i < 3; $i++) {
                $this->db->query("
                    INSERT INTO rate_limit_log
                    (api_key_id, endpoint, ip_address, timestamp)
                    VALUES
                    (:api_key_id, '/api/v1/items', '127.0.0.1', NOW())
                ");
                $this->db->bind(':api_key_id', $keyId2);
                $this->db->execute();
            }

            $this->clearRateLimitCache();

            // Key 1 should allow (8 < 10)
            $result1 = $rateLimiter->check($this->testApiKeyId, 10);
            $this->assertTrue($result1, 'Key 1 should allow (8 < 10)');

            // Key 2 should allow (3 < 5)
            $result2 = $rateLimiter->check($keyId2, 5);
            $this->assertTrue($result2, 'Key 2 should allow (3 < 5)');

        } finally {
            // Cleanup key 2
            $this->db->query("DELETE FROM rate_limit_log WHERE api_key_id = :id");
            $this->db->bind(':id', $keyId2);
            $this->db->execute();

            $this->db->query("DELETE FROM api_keys WHERE id = :id");
            $this->db->bind(':id', $keyId2);
            $this->db->execute();
        }
    }

    /**
     * Test rate limiter with very high limit
     */
    public function testRateLimiterWithHighLimit(): void
    {
        $rateLimiter = new RateLimiter();

        // Set very high limit (10000)
        $this->setRateLimit(10000);

        // Create 100 entries
        for ($i = 0; $i < 100; $i++) {
            $this->createLogEntry();
        }

        $this->clearRateLimitCache();

        // Should allow (100 < 10000)
        $result = $rateLimiter->check($this->testApiKeyId, 10000);
        $this->assertTrue($result, 'Rate limiter should handle high limits correctly');
    }

    /**
     * Test rate limiter with limit of 1
     */
    public function testRateLimiterWithLimitOfOne(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 1
        $this->setRateLimit(1);

        // Create 0 entries - should allow
        $this->clearRateLimitCache();
        $result1 = $rateLimiter->check($this->testApiKeyId, 1);
        $this->assertTrue($result1, 'Should allow when 0 < 1');

        // Create 1 entry - should block
        $this->createLogEntry();
        $this->clearRateLimitCache();
        $result2 = $rateLimiter->check($this->testApiKeyId, 1);
        $this->assertFalse($result2, 'Should block when 1 >= 1');
    }

    /**
     * Test rate limiter correctly isolates keys
     */
    public function testRateLimiterIsolatesKeysCorrectly(): void
    {
        $rateLimiter = new RateLimiter();

        // Create second API key with limit of 3
        $apiKey2 = bin2hex(random_bytes(32));
        $this->db->query("
            INSERT INTO api_keys
            (client_name, key_name, api_key, enabled, rate_limit, created_at)
            VALUES
            ('Isolation Test', 'Test Key 2', :api_key, 1, 3, NOW())
        ");
        $this->db->bind(':api_key', $apiKey2);
        $this->db->execute();
        $keyId2 = $this->db->lastInsertId();

        try {
            // Key 1: Limit 5, create 10 entries (should block)
            $this->setRateLimit(5);
            for ($i = 0; $i < 10; $i++) {
                $this->createLogEntry();
            }

            // Key 2: Limit 3, create 2 entries (should allow)
            for ($i = 0; $i < 2; $i++) {
                $this->db->query("
                    INSERT INTO rate_limit_log
                    (api_key_id, endpoint, ip_address, timestamp)
                    VALUES
                    (:api_key_id, '/api/v1/items', '127.0.0.1', NOW())
                ");
                $this->db->bind(':api_key_id', $keyId2);
                $this->db->execute();
            }

            $this->clearRateLimitCache();

            // Key 1 should be blocked (10 >= 5)
            $result1 = $rateLimiter->check($this->testApiKeyId, 5);
            $this->assertFalse($result1, 'Key 1 should be blocked with 10 entries and limit of 5');

            // Key 2 should be allowed (2 < 3)
            $result2 = $rateLimiter->check($keyId2, 3);
            $this->assertTrue($result2, 'Key 2 should be allowed with 2 entries and limit of 3');

        } finally {
            // Cleanup key 2
            $this->db->query("DELETE FROM rate_limit_log WHERE api_key_id = :id");
            $this->db->bind(':id', $keyId2);
            $this->db->execute();

            $this->db->query("DELETE FROM api_keys WHERE id = :id");
            $this->db->bind(':id', $keyId2);
            $this->db->execute();
        }
    }

    /**
     * Test rate limiter handles negative limit (should treat as disabled)
     */
    public function testRateLimiterHandlesNegativeLimit(): void
    {
        $rateLimiter = new RateLimiter();

        // Set negative limit (should be treated as disabled)
        $this->setRateLimit(-1);

        // Create many entries
        for ($i = 0; $i < 100; $i++) {
            $this->createLogEntry();
        }

        // Should allow (negative limit = disabled)
        $result = $rateLimiter->check($this->testApiKeyId, -1);
        $this->assertTrue($result, 'Rate limiter should allow when limit is negative (disabled)');
    }

    /**
     * Test exact limit boundary
     */
    public function testRateLimiterExactLimitBoundary(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 5
        $this->setRateLimit(5);

        // Create exactly 4 entries - should allow
        for ($i = 0; $i < 4; $i++) {
            $this->createLogEntry();
        }

        $this->clearRateLimitCache();
        $result1 = $rateLimiter->check($this->testApiKeyId, 5);
        $this->assertTrue($result1, 'Should allow when count (4) < limit (5)');

        // Add one more to reach exactly 5 - should block
        $this->createLogEntry();
        $this->clearRateLimitCache();
        $result2 = $rateLimiter->check($this->testApiKeyId, 5);
        $this->assertFalse($result2, 'Should block when count (5) >= limit (5)');
    }

    /**
     * Test logRequest inserts a row into rate_limit_log with correct values
     */
    public function testLogRequestInsertsRow(): void
    {
        $rateLimiter = new RateLimiter();

        // Call logRequest
        $rateLimiter->logRequest($this->testApiKeyId, '/api/test', '127.0.0.1');

        // Query the database to verify the row was inserted
        $this->db->query("
            SELECT api_key_id, endpoint, ip_address
            FROM rate_limit_log
            WHERE api_key_id = :api_key_id
            ORDER BY id DESC
            LIMIT 1
        ");
        $this->db->bind(':api_key_id', $this->testApiKeyId);
        $row = $this->db->fetch();

        $this->assertNotEmpty($row, 'logRequest should insert a row into rate_limit_log');
        $this->assertEquals($this->testApiKeyId, $row->api_key_id, 'api_key_id should match');
        $this->assertEquals('/api/test', $row->endpoint, 'endpoint should match');
        $this->assertEquals('127.0.0.1', $row->ip_address, 'ip_address should match');
    }

    /**
     * Test logRequest invalidates the cache file for the API key
     */
    public function testLogRequestInvalidatesCacheFile(): void
    {
        $rateLimiter = new RateLimiter();

        // Create a cache file manually
        $cacheDir = dirname(dirname(__DIR__)) . '/app/cache/ratelimit/';
        $cacheFile = $cacheDir . "key_{$this->testApiKeyId}.cache";

        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }
        file_put_contents($cacheFile, '5');
        $this->assertFileExists($cacheFile, 'Cache file should exist before logRequest');

        // Call logRequest - should invalidate the cache
        $rateLimiter->logRequest($this->testApiKeyId, '/api/test', '127.0.0.1');

        // Verify cache file was deleted
        $this->assertFileDoesNotExist($cacheFile, 'Cache file should be deleted after logRequest');
    }

    /**
     * Test logRequest with null endpoint still inserts successfully
     */
    public function testLogRequestWithNullEndpoint(): void
    {
        $rateLimiter = new RateLimiter();

        // Call logRequest with null endpoint
        $rateLimiter->logRequest($this->testApiKeyId, null, '192.168.1.1');

        // Query the database to verify the row was inserted
        $this->db->query("
            SELECT api_key_id, endpoint, ip_address
            FROM rate_limit_log
            WHERE api_key_id = :api_key_id
            ORDER BY id DESC
            LIMIT 1
        ");
        $this->db->bind(':api_key_id', $this->testApiKeyId);
        $row = $this->db->fetch();

        $this->assertNotEmpty($row, 'logRequest should insert a row even with null endpoint');
        $this->assertEquals($this->testApiKeyId, $row->api_key_id, 'api_key_id should match');
        $this->assertNull($row->endpoint, 'endpoint should be null');
        $this->assertEquals('192.168.1.1', $row->ip_address, 'ip_address should match');
    }

    /**
     * Test logRequest integration with check - logging enough requests should cause check to block
     */
    public function testLogRequestIntegrationWithCheck(): void
    {
        $rateLimiter = new RateLimiter();

        // Set limit to 5
        $this->setRateLimit(5);

        // Clear cache to start fresh
        $this->clearRateLimitCache();

        // Should allow initially (0 < 5)
        $result = $rateLimiter->check($this->testApiKeyId, 5);
        $this->assertTrue($result, 'Should allow when no requests have been logged');

        // Log 5 requests via logRequest (which also invalidates cache each time)
        for ($i = 0; $i < 5; $i++) {
            $rateLimiter->logRequest($this->testApiKeyId, '/api/test', '127.0.0.1');
        }

        // check() should now block (5 >= 5) since logRequest invalidates cache
        $result = $rateLimiter->check($this->testApiKeyId, 5);
        $this->assertFalse($result, 'Should block after logging 5 requests with a limit of 5');

        // Log one more for good measure
        $rateLimiter->logRequest($this->testApiKeyId, '/api/test', '127.0.0.1');

        // Should still block (6 >= 5)
        $result = $rateLimiter->check($this->testApiKeyId, 5);
        $this->assertFalse($result, 'Should still block after logging 6 requests with a limit of 5');
    }
}
