<?php

/**
 * Admin Portal Entry Point
 * Routes admin domain requests to Admin controller
 *
 * This entry point is used when accessing the admin panel via the admin subdomain.
 * The router will process the URL and route to the appropriate Admin controller method.
 * Root path (/) routes to Admin/login, other paths route to Admin/{method}.
 */

// Bootstrap the framework (loads all relevant config files)
require_once '../../app/bootstrap.php';

// Route to Admin controller with login as default
// The router will check the URL and if it matches an Admin method (like 'dashboard', 'logout', etc.),
// it will override the default method. For root path (/), it will use 'login'.
$app = new App\Core\Router("Admin/login");

