<?php

/*
 * Login Throttle
 * File-based brute force protection for admin login
 * Tracks failed attempts per IP using JSON cache files
 */

namespace App\Classes;

class LoginThrottle {

    private $cacheDir;
    private $maxAttempts = 5;
    private $cooldownSeconds = 300; // 5 minutes

    public function __construct() {
        $this->cacheDir = dirname(dirname(__FILE__)) . '/cache/throttle/';

        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0755, true);
        }
    }

    /**
     * Check if the IP is currently throttled
     *
     * @param string $ip
     * @return bool True if blocked, false if allowed
     */
    public function isThrottled($ip) {
        $data = $this->read($ip);

        if (!$data) {
            return false;
        }

        // Expired cooldown — clear and allow
        if (isset($data['locked_until']) && time() >= $data['locked_until']) {
            $this->clear($ip);
            return false;
        }

        // Currently in cooldown
        if (isset($data['locked_until']) && time() < $data['locked_until']) {
            return true;
        }

        return false;
    }

    /**
     * Record a failed login attempt for an IP
     *
     * @param string $ip
     */
    public function recordFailure($ip) {
        $data = $this->read($ip);

        if (!$data) {
            $data = ['attempts' => 0];
        }

        $data['attempts'] = ($data['attempts'] ?? 0) + 1;
        $data['last_attempt'] = time();

        if ($data['attempts'] >= $this->maxAttempts) {
            $data['locked_until'] = time() + $this->cooldownSeconds;
        }

        $this->write($ip, $data);
    }

    /**
     * Clear throttle data for an IP (e.g. on successful login)
     *
     * @param string $ip
     */
    public function clear($ip) {
        $file = $this->getFilePath($ip);
        if (file_exists($file)) {
            @unlink($file);
        }
    }

    /**
     * Get remaining cooldown seconds (for error message)
     *
     * @param string $ip
     * @return int
     */
    public function getRemainingCooldown($ip) {
        $data = $this->read($ip);

        if ($data && isset($data['locked_until'])) {
            $remaining = $data['locked_until'] - time();
            return max(0, $remaining);
        }

        return 0;
    }

    private function getFilePath($ip) {
        // Sanitise IP for filename
        $safe = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $ip);
        return $this->cacheDir . $safe . '.json';
    }

    private function read($ip) {
        $file = $this->getFilePath($ip);

        if (!file_exists($file)) {
            return null;
        }

        $json = @file_get_contents($file);
        if ($json === false) {
            return null;
        }

        $data = json_decode($json, true);
        return is_array($data) ? $data : null;
    }

    private function write($ip, array $data) {
        $file = $this->getFilePath($ip);
        @file_put_contents($file, json_encode($data));
    }
}
