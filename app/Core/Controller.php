<?php

/*
 * Base Controller
 * Loads models and views
 */

 // Set current namespace (matches folder structure)
namespace App\Core;

class Controller {

	protected $modelNameSpace = 'App\Models\\';
	protected $viewPath = APPROOT . '/Views/';


	// Load model
	public function model($model) {

		$newModel = $this->modelNameSpace . $model;

		// Instantiate model
		return new $newModel;

	}

	// Load view
	protected function view($view, $data = "", $header = "", $footer = "") {

		// Check for view file
		if (file_exists($this->viewPath . $view . '.php')) {

			// Header
			if($header) { require_once $this->viewPath . $header . '.php'; }

			// Require view file
			require_once $this->viewPath . $view . '.php';

			// Footer
			if($footer) { require_once $this->viewPath . $footer . '.php'; }

		} else {

			// Throw exception
			throw new \Exception("Code error: View $view does not exist.  File checked is " . $this->viewPath . $view . '.php');
		}

	}


	public function denyParams404($params) {

		// Don't accept parameters, return 404 instead
		$header = 'components/header';
		$footer = 'components/footer';

		if(!empty($params) && $params[0] !== "") {

			// http response
			http_response_code(404);

			// Render 404 view
			$this->view('errors/404', "", $header, $footer);
			exit;
		}
	}


	protected function maintenanceCheck() {

		// Get maintenance mode value
		$mode = $this->model('Settings')->setting("maintenance_mode");

		// If enabled, redirect to maintenance view
		if ($mode->value == 1) {
			$header = 'components/header';
			$footer = 'components/footer';
			$this->view('errors/maintenance', "", $header, $footer);
			die();
		}
	}


}
