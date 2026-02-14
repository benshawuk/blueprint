<?php

/*
 * App Core Router
 * Parses URL & loads required controller
 * URL Format - /controller/method/params
 */

 // Set current namespace (matches folder structure)
namespace App\Core;

class Router {

	// *** Debug mode (set to 0 for prod) ***
	protected $debugMode = 0;
	protected $env = ENV;

	// *** Default site root controller and method - (Override in routes config) ***
	protected $defaultController = 'Home';
	protected $defaultMethod = 'index';

	// Default params and namespace
	protected $staticRoutes = [];
	protected $params = [];
	protected $nameSpace = 'App\Controllers\\';


	// Construct
	public function __construct($manualRoute="") {

		// Instantiate Router
		$this->router($manualRoute);
	}

	// ** Routing based on URL parameters **
	private function router($manualRoute="") {

		// Get URL array
		$url = $this->getUrl();

		// Get any custom routes from config
		$this->routeOverrides();

		// Overwrite with any manually specified routes
		if($manualRoute !== "") {

			// Break up manual route to get controller and method (e.g "Admin/login")
			$manualRoute = explode('/', $manualRoute);
			$this->defaultController = ucwords($manualRoute[0]);
			$this->defaultMethod = $manualRoute[1];
		}

		// Set Controller, Method, and Params - initial values
		$controller = ucwords($this->defaultController);
		$method = $this->defaultMethod;
		$params = $this->params;

	// Process any static routes
	foreach ($this->staticRoutes as $staticRoute => $value) {

		// Check if first URL parameter matches hard coded static route
		if(!empty($url) && isset($url[0]) && $url[0] == $staticRoute) {

			// Get the hard coded values, and split them up
			$value = explode('/', $value);

			// Set controller and method to hard coded static values
			$controller = ucwords($value[0]);
			$method = $value[1];

			// Shift array
			array_shift($url);
		}
	}

		// Can we match a controller?  If so, then set it
		if (!empty($url)) {
			if ($this->controllerFile($url[0]) !== "") {
				$controller = ucwords($url[0]);
				array_shift($url);
			}
		}

		// Does our current controller have a method?  If so, then set it
		if (!empty($url)) {
			if (method_exists('App\Controllers\\' . $controller, $url[0])) {
				$method = $url[0];
				array_shift($url);
			}
		}

		// If our $url array still has values remaining, then pass them into $params
		if (!empty($url)) {
			$params = $url;
	   }

		// Show router debug info (before controller) if enabled
		if($this->debugMode == 1 && $this->env !== "prod") { echo $this->debugRoute($controller, $method, $params); }


		// Dispatch route - Verify controller exists
		$controllerClass = $this->nameSpace . $controller;
		if (!class_exists($controllerClass)) {
			$this->respond404();
			return;
		}

		// Block magic methods from being dispatched
		if (str_starts_with($method, '__')) {
			$this->respond404();
			return;
		}

		// Verify method exists and is public
		if (!method_exists($controllerClass, $method)) {
			$this->respond404();
			return;
		}
		$ref = new \ReflectionMethod($controllerClass, $method);
		if (!$ref->isPublic()) {
			$this->respond404();
			return;
		}

		// Instantiate controller and call method with params
		$controllerObj = new $controllerClass();
		call_user_func([$controllerObj, $method], $params);

	}


	private function getUrl() {

		// Get clean path without query string
		$url = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

		// Trim whitespace
		$url = trim($url, '/');

		// Sanitize for URL format only
		$url = filter_var($url, FILTER_SANITIZE_URL);

		// Explode into array
		$url = explode('/', $url);

		// Return array
		return $url;
	}


	private function controllerFile($controller) {

		// Check for existence of controller file, return its path
		$controllerFile = '../app/Controllers/' . ucwords($controller) . '.php';
		if(file_exists($controllerFile)) { return $controllerFile; } else { return ""; }
	}

	private function debugRoute($controller, $method, $params) {

		// Debug info about routing process
		$debug = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
		$paramsStr = implode (", ", $params); if ($paramsStr == "") { $paramsStr = "(none)"; }
		$env = ENV;
		$debug = "URL: " . FULLURL . "<br>Controller: " . $controller . "<br>Method: " . $method . "<br>Params: " . $paramsStr . "<br>Env: " . $env . "<br><br>";
		return $debug;
	}

	private function routeOverrides() {

		// Get default site root controller and method overrides from routes config file
		global $defaultController; global $defaultMethod;
		if(isset($defaultController)) { $this->defaultController = $defaultController; }
		if(isset($defaultMethod)) { $this->defaultMethod = $defaultMethod; }

		// Get any custom routes from routes config file
		global $staticRoutes; if(isset($staticRoutes)) { $this->staticRoutes = $staticRoutes; }
	}

	private function respond404() {

		// Send 404 response
		http_response_code(404);
		header('HTTP/1.0 404 Not Found');
		echo '404 - Page Not Found';
	}

}