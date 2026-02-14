<?php

/*
 * Rate Limiter
 * Simple sliding-window rate limiting for API keys
 *
 * Features:
 * - Per-key rate limiting (configurable via api_keys.rate_limit)
 * - Set to 0 or NULL to disable for a specific key
 * - 30-second cache to reduce DB load
 * - Fail-closed safety (blocks requests on errors)
 */

namespace App\Core;

class RateLimiter {

    private $db;
    private $cacheDir;
    private $cacheTTL = 30; // Cache for 30 seconds
    private $tableName;

    public function __construct($tableName = 'rate_limit_log') {
        $this->db = new Model();
        $this->tableName = $tableName;
        $this->cacheDir = dirname(dirname(__FILE__)) . '/cache/ratelimit/';

        // Create cache dir if doesn't exist
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }


    /**
     * Check if request should be allowed based on rate limit
     *
     * @param int $apiKeyId - API key ID
     * @param int|null $rateLimit - Max requests per hour (0 or NULL = unlimited)
     * @return bool - True if allowed, false if blocked
     */
    public function check($apiKeyId, $rateLimit) {

        // No limit set (0 or null) = unlimited (rate limiting disabled)
        if (!$rateLimit || $rateLimit <= 0) {
            return true;
        }

        try {
            // Get current request count in last hour
            $count = $this->getRequestCount($apiKeyId);

            // Block if over limit
            if ($count >= $rateLimit) {
                return false;
            }

            return true;

        } catch (\Exception $e) {
            // Fail closed - block request if rate limit check fails
            logger("Rate limit check failed for key {$apiKeyId}: " . $e->getMessage(), "general-log.txt");
            return false;
        }
    }


    /**
     * Get request count for API key in last hour
     * Uses cache to reduce DB load (30-second TTL)
     */
    private function getRequestCount($apiKeyId) {

        // Check cache first
        $cached = $this->getCachedCount($apiKeyId);
        if ($cached !== null) {
            return $cached;
        }

        // Query database
        $this->db->query("
            SELECT COUNT(*) as count
            FROM {$this->tableName}
            WHERE api_key_id = :api_key_id
            AND timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");

        $this->db->bind(':api_key_id', $apiKeyId);
        $result = $this->db->fetch();

        $count = $result->count ?? 0;

        // Cache the count
        $this->setCachedCount($apiKeyId, $count);

        return $count;
    }


    /**
     * Get cached count if still valid
     */
    private function getCachedCount($apiKeyId) {
        $cacheFile = $this->cacheDir . "key_{$apiKeyId}.cache";

        if (!file_exists($cacheFile)) {
            return null;
        }

        // Check cache age (30 seconds)
        if (time() - filemtime($cacheFile) > $this->cacheTTL) {
            @unlink($cacheFile);
            return null;
        }

        $data = @file_get_contents($cacheFile);
        return $data !== false ? (int)$data : null;
    }


    /**
     * Cache the request count
     */
    private function setCachedCount($apiKeyId, $count) {
        $cacheFile = $this->cacheDir . "key_{$apiKeyId}.cache";
        @file_put_contents($cacheFile, $count);
    }


    /**
     * Log a request for rate limiting purposes
     * Inserts a row into the rate_limit_log table
     *
     * @param int $apiKeyId - API key ID
     * @param string|null $endpoint - Request endpoint
     * @param string|null $ipAddress - Client IP address
     */
    public function logRequest($apiKeyId, $endpoint = null, $ipAddress = null) {

        try {
            $this->db->query("
                INSERT INTO {$this->tableName}
                (api_key_id, endpoint, ip_address, timestamp)
                VALUES
                (:api_key_id, :endpoint, :ip_address, NOW())
            ");

            $this->db->bind(':api_key_id', $apiKeyId);
            $this->db->bind(':endpoint', $endpoint);
            $this->db->bind(':ip_address', $ipAddress);
            $this->db->execute();

            // Invalidate cache so next check reflects the new request
            $cacheFile = $this->cacheDir . "key_{$apiKeyId}.cache";
            if (file_exists($cacheFile)) {
                @unlink($cacheFile);
            }

        } catch (\Exception $e) {
            // Fail silently - don't break the request if logging fails
            logger("Rate limit log failed for key {$apiKeyId}: " . $e->getMessage(), "general-log.txt");
        }
    }


    /**
     * Get current count without cache (for debugging/logging)
     */
    public function getCurrentCount($apiKeyId) {
        $this->db->query("
            SELECT COUNT(*) as count
            FROM {$this->tableName}
            WHERE api_key_id = :api_key_id
            AND timestamp >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");

        $this->db->bind(':api_key_id', $apiKeyId);
        $result = $this->db->fetch();

        return $result->count ?? 0;
    }
}
