<?php

/*
 * API Authentication Middleware
 * Handles Bearer token authentication for API endpoints
 *
 * Usage:
 * $auth = new \App\Middleware\ApiAuth();
 * $client = $auth->authenticate(); // Returns client object or exits with 401/403
 */

namespace App\Middleware;

use App\Core\Model;
use App\Core\ApiResponse;

class ApiAuth {

    protected $db;
    protected $client;

    /**
     * Trusted proxy IP addresses/CIDR ranges
     * Only trust X-Forwarded-For when REMOTE_ADDR matches one of these
     * Configured via TRUSTED_PROXIES constant (comma-separated); localhost always included
     */
    protected $trustedProxies = [];

    public function __construct() {
        $this->db = new Model();

        // Always trust localhost
        $this->trustedProxies = ['127.0.0.1', '::1'];

        // Add configured proxies from constant
        if (defined('TRUSTED_PROXIES') && TRUSTED_PROXIES !== '') {
            $configured = array_map('trim', explode(',', TRUSTED_PROXIES));
            $this->trustedProxies = array_merge($this->trustedProxies, $configured);
        }
    }


    /**
     * Main authentication method
     * Validates API key and returns authenticated client with key info
     * Exits with error response if authentication fails
     *
     * @return object $result - Object with client and key_info properties
     */
    public function authenticate() {

        // Extract API key from Authorization header
        $apiKey = $this->extractApiKey();

        if (!$apiKey) {
            ApiResponse::unauthorized('Missing API key. Please provide Authorization header with Bearer token.');
        }

        // Validate API key and get key info + client
        $result = $this->validateApiKey($apiKey);

        if (!$result) {
            ApiResponse::unauthorized('Invalid API key');
        }

        // Check if API key is enabled
        if ($result->key_info->enabled != 1) {
            ApiResponse::forbidden('API key is disabled');
        }

        // Check if key has expired
        if ($result->key_info->expires_at && strtotime($result->key_info->expires_at) < time()) {
            ApiResponse::forbidden('API key has expired');
        }

        // Optional: Check IP whitelist
        // NULL/empty or '*' means accept all IPs
        if ($result->key_info->ip_whitelist && trim($result->key_info->ip_whitelist) !== '' && trim($result->key_info->ip_whitelist) !== '*') {
            $this->checkIpWhitelist($result->key_info->ip_whitelist, $result);
        }

        // Optional: Check rate limit (disabled if rate_limit is 0 or NULL)
        $rateLimiter = null;
        if ($result->key_info->rate_limit && $result->key_info->rate_limit > 0) {
            $rateLimiter = new \App\Core\RateLimiter();
            if (!$rateLimiter->check($result->key_info->id, $result->key_info->rate_limit)) {

                // Log rate limit exceeded
                $this->logRateLimitExceeded($result, $rateLimiter);

                // Return 429 response
                ApiResponse::tooManyRequests(
                    'Rate limit exceeded. Please wait before making more requests.',
                    3600 // Retry after 1 hour
                );
            }
        }

        // Update usage statistics
        $this->updateKeyUsage($result->key_info->id);

        // Log request for rate limiting
        $rateLimiter = $rateLimiter ?? new \App\Core\RateLimiter();
        $rateLimiter->logRequest(
            $result->key_info->id,
            $_SERVER['REQUEST_URI'] ?? null,
            $this->getClientIp()
        );

        // Store client for later use
        $this->client = $result->client;

        // Log successful authentication
        $this->logApiRequest($result->client->name, 'authenticated', $result->key_info->key_name);

        return $result;
    }


    /**
     * Extract API key from Authorization header
     * Supports: Authorization: Bearer <key>
     *
     * @return string|null - API key or null if not found
     */
    private function extractApiKey() {

        // Check for Authorization header
        $headers = $this->getRequestHeaders();

        if (isset($headers['Authorization'])) {
            $authHeader = $headers['Authorization'];
        } elseif (isset($headers['authorization'])) {
            $authHeader = $headers['authorization'];
        } else {
            return null;
        }

        // Extract Bearer token
        if (preg_match('/Bearer\s+(.+)/i', $authHeader, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }


    /**
     * Get all request headers (cross-server compatible)
     *
     * @return array - Request headers
     */
    private function getRequestHeaders() {

        // Try native function first (Apache, Nginx with FastCGI)
        if (function_exists('getallheaders')) {
            return getallheaders();
        }

        // Fallback for servers that don't support getallheaders()
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (substr($key, 0, 5) == 'HTTP_') {
                $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
                $headers[$header] = $value;
            }
        }

        return $headers;
    }


    /**
     * Validate API key against database
     *
     * @param string $apiKey - API key to validate
     * @return object|false - Object with client and key_info properties, or false if invalid
     */
    private function validateApiKey($apiKey) {

        // Sanitize API key (alphanumeric only)
        $apiKey = preg_replace('/[^a-zA-Z0-9]/', '', $apiKey);

        // Hash the incoming key to compare against stored SHA-256 hash
        $apiKeyHash = hash('sha256', $apiKey);

        // Query database for matching API key hash
        $this->db->query("
            SELECT
                k.id as key_id,
                k.client_name,
                k.key_name,
                k.api_key,
                k.enabled,
                k.ip_whitelist,
                k.rate_limit,
                k.permissions,
                k.expires_at,
                k.last_used_at,
                k.usage_count
            FROM api_keys k
            WHERE k.api_key = :api_key
            LIMIT 1
        ");

        $this->db->bind(':api_key', $apiKeyHash);

        // Fetch single result
        $row = $this->db->fetch();

        if (!$row) {
            return false;
        }

        // Constant-time comparison to prevent timing attacks
        if (!hash_equals($row->api_key, $apiKeyHash)) {
            return false;
        }

        // Structure the result into client and key_info objects
        $result = (object) [
            'client' => (object) [
                'name' => $row->client_name
            ],
            'key_info' => (object) [
                'id' => $row->key_id,
                'key_name' => $row->key_name,
                'enabled' => $row->enabled,
                'ip_whitelist' => $row->ip_whitelist,
                'rate_limit' => $row->rate_limit,
                'permissions' => $row->permissions,
                'expires_at' => $row->expires_at,
                'last_used_at' => $row->last_used_at,
                'usage_count' => $row->usage_count
            ]
        ];

        return $result;
    }


    /**
     * Check if request IP is in whitelist
     *
     * @param string $whitelist - Comma-separated list of allowed IPs (or '*' for all)
     * @param object $authResult - Authentication result with client and key_info
     */
    private function checkIpWhitelist($whitelist, $authResult) {

        // Get client IP address
        $clientIp = $this->getClientIp();

        // Parse whitelist (comma-separated)
        $allowedIps = array_map('trim', explode(',', $whitelist));

        // Check if client IP is in whitelist
        if (!in_array($clientIp, $allowedIps)) {

            // Log to file
            $this->logIpBlockToFile($clientIp, $authResult);

            ApiResponse::forbidden("Access denied from IP address: {$clientIp}");
        }
    }


    /**
     * Get client IP address (handles proxies securely)
     * Only trusts X-Forwarded-For when REMOTE_ADDR is a trusted proxy.
     * When trusted, uses the rightmost IP not in the trusted proxy list.
     *
     * @return string - Client IP address
     */
    private function getClientIp() {

        $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        // Only trust forwarded headers if REMOTE_ADDR is a trusted proxy
        if (!$this->isTrustedProxy($remoteAddr)) {
            return $remoteAddr;
        }

        // Parse X-Forwarded-For: client, proxy1, proxy2
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']));

            // Walk from right to left, find the first IP that is NOT a trusted proxy
            for ($i = count($ips) - 1; $i >= 0; $i--) {
                if (!$this->isTrustedProxy($ips[$i])) {
                    return $ips[$i];
                }
            }
        }

        return $remoteAddr;
    }


    /**
     * Check if an IP address is in the trusted proxy list
     *
     * @param string $ip - IP address to check
     * @return bool - True if the IP is a trusted proxy
     */
    private function isTrustedProxy($ip) {

        foreach ($this->trustedProxies as $trusted) {

            // CIDR notation
            if (strpos($trusted, '/') !== false) {
                if ($this->ipInCidr($ip, $trusted)) {
                    return true;
                }
            } else {
                // Exact match
                if ($ip === $trusted) {
                    return true;
                }
            }
        }

        return false;
    }


    /**
     * Check if an IP address falls within a CIDR range
     *
     * @param string $ip - IP address to check
     * @param string $cidr - CIDR notation (e.g. 10.0.0.0/8)
     * @return bool
     */
    private function ipInCidr($ip, $cidr) {

        list($subnet, $bits) = explode('/', $cidr);

        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);

        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $mask = -1 << (32 - (int)$bits);
        $subnetLong &= $mask;

        return ($ipLong & $mask) === $subnetLong;
    }


    /**
     * Log API request for monitoring/debugging
     *
     * @param string $clientName - Client name
     * @param string $status - Request status (authenticated, ip_blocked, etc.)
     * @param string $details - Additional details
     */
    private function logApiRequest($clientName, $status, $details = '') {

        $logEntry = date('Y-m-d H:i:s') . " | Client: {$clientName} | Status: {$status}";

        if ($details) {
            $logEntry .= " | Details: {$details}";
        }

        $endpoint = $_SERVER['REQUEST_URI'] ?? 'unknown';
        $logEntry .= " | Endpoint: {$endpoint}\n";

        // Use existing logger helper
        logger($logEntry, 'api-requests.txt');
    }


    /**
     * Log IP block to file
     *
     * @param string $clientIp - Blocked client IP address
     * @param object $authResult - Authentication result with client and key_info
     */
    private function logIpBlockToFile($clientIp, $authResult) {

        $logEntry = date('Y-m-d H:i:s') . " | IP Blocked: {$clientIp} | Client: {$authResult->client->name} | Key: {$authResult->key_info->key_name}\n";
        logger($logEntry, 'api-ip-blocks.txt');
    }


    /**
     * Update key usage statistics
     *
     * @param int $keyId - API key ID
     */
    private function updateKeyUsage($keyId) {

        $this->db->query("
            UPDATE api_keys
            SET last_used_at = NOW(),
                usage_count = usage_count + 1
            WHERE id = :key_id
        ");

        $this->db->bind(':key_id', $keyId);
        $this->db->execute();
    }


    /**
     * Log rate limit exceeded to file
     *
     * @param object $authResult - Authentication result with client and key_info
     * @param \App\Core\RateLimiter $rateLimiter - Rate limiter instance
     */
    private function logRateLimitExceeded($authResult, $rateLimiter) {

        try {
            $endpoint = $_SERVER['REQUEST_URI'] ?? 'unknown';
            $clientIp = $this->getClientIp();

            // Get current count for logging
            $currentCount = $rateLimiter->getCurrentCount($authResult->key_info->id);
            $rateLimit = $authResult->key_info->rate_limit;

            // Log to text file
            $logEntry = date('Y-m-d H:i:s') . " | Rate Limit Exceeded | Key ID: {$authResult->key_info->id} | Key Name: {$authResult->key_info->key_name} | Client: {$authResult->client->name} | IP: {$clientIp} | Count: {$currentCount}/{$rateLimit} | Endpoint: {$endpoint}\n";
            logger($logEntry, 'api-rate-limit.txt');

        } catch (\Exception $e) {
            // Log errors but don't fail the request
            logger("Failed to log rate limit exceeded: " . $e->getMessage(), "general-log.txt");
        }
    }


    /**
     * Get authenticated client (if authenticate() was called)
     *
     * @return object|null - Client object or null
     */
    public function getClient() {
        return $this->client;
    }


    /**
     * Generate a new API key (for admin use)
     *
     * @return string - 64-character hex API key
     */
    public static function generateApiKey() {
        return bin2hex(random_bytes(32));
    }

}
