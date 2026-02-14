<?php

/*
 * Custom routes - app/site specific
 * Specify default site root controller and method/action and add any static routes
 */


 // Declare as globals
 global $defaultController; global $defaultMethod; global $staticRoutes;


// ** Default controller and method for site root **
$defaultController = 'Home';
$defaultMethod = 'index';


// ** Static Routes **
$staticRoutes = [
    'admin' => 'Admin/login',
    'api' => 'Api/index',
];
