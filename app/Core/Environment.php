<?php

/*
 * Detect and Set Environment
 * Display or log errors appropriately:
 * Pretty debug errors for dev, polite notice and background logging for prod
 */

 // Set current namespace (matches folder structure)
namespace App\Core;

class Environment {

    public static function detect() {

        // If ENV_NAME is already defined, use that value
        if (defined('ENV_NAME')) {
            $env = ENV_NAME;
        } else {

            // Default environment (Prod)
            $env = "prod";

            // Dev env detect override by OS (if MacOS - it's dev)
            $serveros = php_uname('s');
            if ($serveros === "Darwin") {
                $env = "dev";
            }

            // ** Detection for staging (based on subdomain ending in: -stg) ** //
            if (php_sapi_name() != "cli") {

                $subdomain = join('.', explode('.', $_SERVER['HTTP_HOST'], -3));
                if (str_ends_with($subdomain, '-stg')) {
                    $env = "stg";
                }
            }
        }

        // ** Whoops for debugging and error display handling - https://github.com/filp/whoops **
        $whoops = new \Whoops\Run;

		// Set error reporting to full for dev environment
	    if ($env == "dev") {

            // Additional debug error reporting
            error_reporting(-1);
	        ini_set("display_errors", 1);
            defined('SHOW_DEBUG_BACKTRACE') || define('SHOW_DEBUG_BACKTRACE', true);

            // CLI errors
            if (\Whoops\Util\Misc::isCommandLine()){
                $whoops->pushHandler(new \Whoops\Handler\PlainTextHandler);
            } else {

            // Visual 'pretty' debug errors (web)
            $whoops->pushHandler(new \Whoops\Handler\PrettyPageHandler);

            }

		} else {

            // 'Non-dev' environment, so definitely don't show errors to user
            ini_set('display_errors', '0');
            error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_STRICT & ~E_USER_NOTICE & ~E_USER_DEPRECATED);

            // Disable Kint (debugging toolbar) if available
            if (class_exists('\Kint')) {
                \Kint::$enabled_mode = false;
            }

            // Production handler
            $whoops->pushHandler(function($e){

                // Log error to file
                logger("Server error 500: $e \n\n", "server-error-500.txt");

                // Redirect to 'user friendly' (polite) 500 error (unless script is running on CLI)
                if (php_sapi_name() != "cli") {
                    redirect('errors/e500');
                } else {

                    // Display error only on CLI
                    print_r($e);
                }

                // Kill app instance
                die("error 500");
            });

        }

        // Register whoops
        $whoops->register();

        // Return environment
        return $env;
    }

}
