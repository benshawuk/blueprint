<?php

/**
 * BluePrint App Framework - Light, Custom PHP Mini-Framework
 * @author Ben Shaw
 * @link ../docs
 * @license http://opensource.org/licenses/MIT MIT License
 * @version (see FW_VERS)
 */

/*
 * Public index file
 * Front Controller
 */


// Bootstrap the framework (loads all relevant config files)
require_once '../app/bootstrap.php';

// Instantiate router (handles all URL requests), starts instance of app
$app = new App\Core\Router;
