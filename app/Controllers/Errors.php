<?php

/*
 * Errors Controller
 * Handles error pages (404, 500)
 */

namespace App\Controllers;

use App\Core\Controller;

class Errors extends Controller {

    /**
     * 404 Not Found
     */
    public function index() {

        http_response_code(404);
        $this->view('errors/404');
    }

    /**
     * 500 Internal Server Error
     */
    public function e500() {

        http_response_code(500);
        $this->view('errors/500');
    }

}
