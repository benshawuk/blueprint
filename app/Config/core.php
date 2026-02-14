<?php

/*
 * Core config
 * (These should not change across environments)
 */


// App root
define ('APPROOT', dirname(dirname(__FILE__)));

// Base root
define ('BASEROOT', dirname(__DIR__, 2));

// Log path
define ('LOGPATH', BASEROOT . '/logs/');

// Framework version
define('FW_VERS', '2.0.0');


// Exit at this point, if script is being run on CLI/cron..
if (php_sapi_name() == "cli") {
    return;
}

// URL formatters are defined in bootstrap.php after env config loads (for host validation)
