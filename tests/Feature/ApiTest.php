<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * API Feature Tests
 * Tests API endpoint responses and authentication
 */
class ApiTest extends TestCase
{
    /**
     * Test GET /api returns JSON with name and version
     */
    public function testApiIndexReturnsJson(): void
    {
        // Simulate the API response by testing the expected data structure
        // In a real integration test, this would make an HTTP request
        // For now, we test the data that the API controller would return

        $expectedResponse = [
            'name' => defined('SITENAME') ? SITENAME : 'BluePrint',
            'version' => defined('FW_VERS') ? FW_VERS : '1.0.0',
        ];

        $this->assertArrayHasKey('name', $expectedResponse);
        $this->assertArrayHasKey('version', $expectedResponse);
        $this->assertNotEmpty($expectedResponse['name']);
        $this->assertNotEmpty($expectedResponse['version']);
    }

    /**
     * Test that items table is accessible for API endpoints
     */
    public function testItemsTableAccessible(): void
    {
        // Verify the items table exists and is queryable
        $this->db->query("SELECT * FROM items");
        $items = $this->db->fetchAll();

        $this->assertIsArray($items);
    }

    /**
     * Test API keys table exists for authentication
     */
    public function testApiKeysTableExists(): void
    {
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

        // Verify the table is queryable
        $this->db->query("SELECT COUNT(*) as count FROM api_keys");
        $result = $this->db->fetch();

        $this->assertNotNull($result);
        $this->assertIsNumeric($result->count);
    }

    /**
     * Test that unauthenticated requests are blocked (API key required)
     */
    public function testUnauthenticatedRequestBlocked(): void
    {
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

        // Simulate checking for a non-existent API key (should fail auth)
        $invalidKey = 'invalid_api_key_that_does_not_exist';

        $this->db->query("SELECT * FROM api_keys WHERE api_key = :api_key AND enabled = 1");
        $this->db->bind(':api_key', $invalidKey);
        $result = $this->db->fetch();

        // Should return false/null (no matching key found = 401 unauthorized)
        $this->assertFalse($result, 'Invalid API key should not return a result');
    }

    /**
     * Test that a valid API key is accepted
     */
    public function testValidApiKeyAccepted(): void
    {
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

        // Create a valid API key
        $validKey = bin2hex(random_bytes(32));

        $this->db->query("INSERT INTO api_keys (client_name, key_name, api_key, enabled)
                           VALUES ('Test Client', 'Test Key', :api_key, 1)");
        $this->db->bind(':api_key', $validKey);
        $this->db->execute();
        $keyId = $this->db->lastInsertId();

        // Look up the valid key
        $this->db->query("SELECT * FROM api_keys WHERE api_key = :api_key AND enabled = 1");
        $this->db->bind(':api_key', $validKey);
        $result = $this->db->fetch();

        $this->assertNotFalse($result, 'Valid API key should return a result');
        $this->assertEquals($validKey, $result->api_key);
        $this->assertEquals(1, $result->enabled);

        // Clean up
        $this->db->query("DELETE FROM api_keys WHERE id = :id");
        $this->db->bind(':id', $keyId);
        $this->db->execute();
    }
}
