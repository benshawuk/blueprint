<?php

/**
 * Test Bootstrap
 * Sets up the testing environment and loads necessary dependencies
 */

// Set testing environment
define('ENV_NAME', 'testing');

// Load Composer autoloader
require_once __DIR__ . '/../vendor/autoload.php';

// Load core configuration
require_once __DIR__ . '/../app/Config/core.php';

// Load test-specific configuration
require_once __DIR__ . '/../app/Config/test.php';

// Load helpers
require_once __DIR__ . '/../app/Helpers/logger.php';
require_once __DIR__ . '/../app/Helpers/redirect.php';
require_once __DIR__ . '/../app/Helpers/Sodium.php';
require_once __DIR__ . '/../app/Helpers/script.php';
require_once __DIR__ . '/../app/Helpers/str_replace_first.php';
require_once __DIR__ . '/../app/Helpers/plural.php';
require_once __DIR__ . '/../app/Helpers/dd.php';
require_once __DIR__ . '/../app/Helpers/console.php';

// Start session for testing (suppress warnings if headers already sent)
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Set timezone
date_default_timezone_set("Europe/London");
