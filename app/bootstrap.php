<?php

/*
 * Bootstrap - Loads autoloader, environment, site config files, additional "helper modules" (standard PHP functions)
 */


// Load core config
require_once 'Config/core.php';

// Composer autoloader (required for PSR-4 autoloader)
require_once BASEROOT . '/vendor/autoload.php';

// Scan 'helpers' folder and load each function (ignoring hidden .files)
loadConfig('Helpers/', 1);

// ** Detect and define environment **
$env = \App\Core\Environment::detect();
define('ENV', $env);

// Load config for environment
loadConfig($env);

// URL formatters (defined after env config so URL_HARDCODED_DOMAIN is available for host validation)
if (php_sapi_name() !== 'cli') {
    if ($_SERVER['SERVER_PORT'] == '443' || $_SERVER['SERVER_PORT'] == '4433') {
        $urlProtocol = 'https://';
    } else {
        $urlProtocol = 'http://';
    }
    define('URL_PROTOCOL', $urlProtocol);

    // Validate HTTP_HOST against allowed domains to prevent host header injection
    $allowedHosts = array_filter([
        defined('URL_HARDCODED_DOMAIN') ? URL_HARDCODED_DOMAIN : '',
        defined('ADMIN_DOMAIN') ? ADMIN_DOMAIN : '',
    ]);
    $hostWithoutPort = strtolower(explode(':', $_SERVER['HTTP_HOST'] ?? '')[0]);
    $hostIsAllowed = in_array($hostWithoutPort, array_map('strtolower', $allowedHosts), true);
    $safeHost = $hostIsAllowed ? $_SERVER['HTTP_HOST'] : URL_HARDCODED_DOMAIN;

    define('URL_DOMAIN', $safeHost);
    define('BASEURL', URL_PROTOCOL . URL_DOMAIN);
    define('FULLURL', URL_PROTOCOL . URL_DOMAIN . $_SERVER['REQUEST_URI']);
}

// Load front end libraries/CDN
loadConfig('front');

// Load custom routes
loadConfig('routes');

// Scan view modules folder and load each one (ignoring hidden .files)
loadConfig('Views/modules/', 1);

// Ensure $_GET contains original query parameters from the request URI
// Web servers may strip query params during internal URL rewriting (e.g. try_files)
// This makes the app web-server agnostic — $_GET always reflects what the client sent
if (php_sapi_name() !== 'cli' && isset($_SERVER['REQUEST_URI'])) {
    $queryString = parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY);
    if ($queryString) {
        parse_str($queryString, $originalParams);
        $_GET = array_merge($originalParams, $_GET);
    }
}

// Security headers (only for web requests, not CLI)
if (php_sapi_name() !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');

    // HSTS - only when HTTPS is confirmed
    if (defined('FORCE_HTTPS') && FORCE_HTTPS === true) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    // Build Content-Security-Policy
    $cspDirectives = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' cdn.tailwindcss.com unpkg.com cdnjs.cloudflare.com cdn.datatables.net",
        "style-src 'self' 'unsafe-inline' cdn.datatables.net fonts.googleapis.com cdn.tailwindcss.com",
        "font-src 'self' fonts.gstatic.com",
        "img-src 'self' data:",
        "connect-src 'self'",
    ];

    // Frame ancestors
    if (defined('IFRAME_ALLOWED_DOMAINS') && IFRAME_ALLOWED_DOMAINS !== '') {
        $allowedDomains = IFRAME_ALLOWED_DOMAINS;

        if ($allowedDomains === '*') {
            $cspDirectives[] = "frame-ancestors *";
            header('Permissions-Policy: storage-access=self');
        } else {
            $domains = array_map('trim', explode(',', $allowedDomains));
            $frameSources = "'self' " . implode(' ', array_map(function($domain) {
                return 'https://' . $domain . ' http://' . $domain;
            }, $domains));
            $cspDirectives[] = "frame-ancestors {$frameSources}";
            header('Permissions-Policy: storage-access=self');
        }
    } else {
        $cspDirectives[] = "frame-ancestors 'self'";
        header('X-Frame-Options: SAMEORIGIN');
    }

    header('Content-Security-Policy: ' . implode('; ', $cspDirectives));
}


// *** Function required for loading config files ***
function loadConfig($config, $scan=0) {

    // Load file from app/config folder
    if($scan == 0) {
        $config = APPROOT . '/Config/' . $config . '.php';
        if (file_exists($config)) { require_once $config; } else { die("Config file not found: $config"); }
    }

    // Scan directory and load each file
    elseif($scan == 1) {
        $scanFuncs = preg_grep('/^([^.])/', scandir(APPROOT . '/' . $config));
        foreach ($scanFuncs as $file) { require_once APPROOT . '/' . $config . $file; }
    }
}
