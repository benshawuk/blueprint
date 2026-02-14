<?php

/*
 * Set session
 * Get and set session datas
 */

 // Set current namespace (matches folder structure)
namespace App\Classes;


class Session {

    public function __construct() {

		// Initiate session
        $this->startSession();
    }

    protected function startSession() {

        // Start session, if not already started
        if (session_status() === PHP_SESSION_NONE) {
            // Detect if using HTTPS (for Secure cookie flag)
            $isSecure = false;

            // FORCE_HTTPS config option - use when behind a load balancer that doesn't pass HTTPS headers
            // This is required for cross-domain iframe embedding to work (SameSite=None requires Secure)
            if (defined('FORCE_HTTPS') && FORCE_HTTPS === true) {
                $isSecure = true;
            } elseif (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
                $isSecure = true;
            } elseif (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
                $isSecure = true;
            } elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
                $isSecure = true;
            }

            // Cookie domain configuration
            // For cross-site iframe embedding, we DON'T set a cookie domain
            // This lets the browser default to the current host, which works correctly
            // for third-party cookie contexts with SameSite=None
            //
            // Only set cookie domain if IFRAME_ALLOWED_DOMAINS is empty (no cross-site embedding needed)
            // and we need subdomain sharing
            $cookieDomain = '';
            $isCrossSiteEnabled = defined('IFRAME_ALLOWED_DOMAINS') && IFRAME_ALLOWED_DOMAINS !== '';

            if (!$isCrossSiteEnabled && defined('URL_HARDCODED_DOMAIN') && URL_HARDCODED_DOMAIN !== '') {
                // Cross-site NOT enabled - use subdomain sharing logic
                $parts = explode('.', URL_HARDCODED_DOMAIN);
                if (count($parts) >= 3) {
                    $baseDomain = implode('.', array_slice($parts, 1));
                    $cookieDomain = '.' . $baseDomain;
                } elseif (count($parts) >= 2) {
                    $cookieDomain = '.' . URL_HARDCODED_DOMAIN;
                }
            }
            // When cross-site IS enabled, $cookieDomain stays empty
            // Browser defaults to current host which works for third-party cookies

            // Configure session cookie for iframe support
            // SameSite=None allows cookies to work in cross-site contexts (like iframes)
            // Secure=true is required when SameSite=None is used (requires HTTPS)
            // Use array format for PHP 7.3+, fallback to individual params for older versions
            if (PHP_VERSION_ID >= 70300) {
                // PHP 7.3+ supports array format
                // SameSite=None requires Secure AND cross-site embedding to be enabled
                // Use Lax for all other cases (HTTPS without iframe, and HTTP)
                if ($isSecure && $isCrossSiteEnabled) {
                    session_set_cookie_params([
                        'lifetime' => 0, // Session cookie (expires when browser closes)
                        'path' => '/',
                        'domain' => $cookieDomain, // Set to base domain for subdomain sharing
                        'secure' => true, // Required when SameSite=None
                        'httponly' => true, // Prevent JavaScript access (security)
                        'samesite' => 'None' // Allow cookies in cross-site contexts (iframes)
                    ]);
                } else {
                    // Lax is safe default (iframes won't work but site won't break)
                    session_set_cookie_params([
                        'lifetime' => 0,
                        'path' => '/',
                        'domain' => $cookieDomain, // Set to base domain for subdomain sharing
                        'secure' => $isSecure,
                        'httponly' => true,
                        'samesite' => 'Lax'
                    ]);
                }
            } else {
                // Older PHP versions - individual parameters (note: SameSite not available)
                session_set_cookie_params(0, '/', $cookieDomain, $isSecure, true);
            }

            session_start();

            // For older PHP versions, set SameSite via ini_set if available
            if (PHP_VERSION_ID < 70300 && PHP_VERSION_ID >= 70000) {
                if ($isSecure) {
                    // Attempt to set SameSite=None via header (PHP 7.0-7.2 workaround)
                    $cookieParams = session_get_cookie_params();
                    $cookieName = session_name();
                    if (isset($_COOKIE[$cookieName])) {
                        // Cookie already set, may need to be re-sent with SameSite
                        // This is a limitation - full support requires PHP 7.3+
                    }
                }
            }
        }
    }

    public function set($name,$value) {
        $_SESSION[$name] = $value;
    }

    public function get($name) {

        // Gets named item from session
        if(isset($_SESSION[$name]) ) {
            return $_SESSION[$name];
        }
    }

    public function unset($name) {

        // Removes named item from session
        unset($_SESSION[$name]);
    }

    public function kill() {

        // Unset and destroy session
        unset($_SESSION);
        session_destroy();
    }



    // ****  User specific functions  ****

    public function loggedIn() {

        // Check for user object in session (user is effectively authenticated)
        if(isset($_SESSION['user'])) {

            // Return true
            return true;
        }
    }


    public function loggedInUser() {

        // Check for name in user object in session (internal user is effecively authenticated)
        if(isset($_SESSION['user']->username)) {

            // Return true
            return true;
        }
    }



    // ****  CSRF Protection Functions  ****

    /**
     * Generate a new CSRF token and store it in session
     * @return string The generated CSRF token
     */
    public function generateCsrfToken() {
        $token = bin2hex(random_bytes(32));

        // Store in array for multi-tab support
        // Admins may have many tabs open; regular users only need a few
        $maxTokens = ($this->get('adminIsLoggedIn') == 1) ? 50 : 5;
        $tokens = $this->get('csrf_tokens') ?: [];
        $tokens[] = ['token' => $token, 'time' => time()];
        if (count($tokens) > $maxTokens) {
            $tokens = array_slice($tokens, -$maxTokens);
        }
        $this->set('csrf_tokens', $tokens);

        // Keep single token for backwards compatibility
        $this->set('csrf_token', $token);
        $this->set('csrf_token_time', time());

        return $token;
    }

    /**
     * Validate a CSRF token against the session
     * @param string $token The token to validate
     * @return bool True if valid, false otherwise
     */
    public function validateCsrfToken($token) {
        if (!is_string($token)) return false;

        $sessionTimeout = ini_get('session.gc_maxlifetime') ?: 14400;

        // Check multi-token array first
        $tokens = $this->get('csrf_tokens') ?: [];
        foreach ($tokens as $stored) {
            if (isset($stored['token']) && isset($stored['time'])
                && (time() - $stored['time']) <= $sessionTimeout
                && hash_equals($stored['token'], $token)) {
                return true;
            }
        }

        // Fallback to single token (backwards compatibility)
        $sessionToken = $this->get('csrf_token');
        $tokenTime = $this->get('csrf_token_time');
        if ($sessionToken && $tokenTime && (time() - $tokenTime) <= $sessionTimeout) {
            return hash_equals($sessionToken, $token);
        }

        return false;
    }

}