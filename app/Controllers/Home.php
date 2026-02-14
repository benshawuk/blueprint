<?php

/*
 * Home Controller
 * Public-facing homepage and about page
 */

namespace App\Controllers;

use App\Core\Controller;

class Home extends Controller {

    /**
     * Homepage - display all items
     */
    public function index() {

        // Check maintenance mode
        $this->maintenanceCheck();

        // Load Example model and get all items
        $items = $this->model('Example')->getAll();

        // Pass data to view
        $data = (object) [
            'title' => 'Home',
            'items' => $items
        ];

        // Render view
        $this->view('pages/index', $data, 'components/header', 'components/footer');
    }

    /**
     * About page - framework info
     */
    public function about() {

        $data = (object) [
            'title' => 'About'
        ];

        $this->view('pages/about', $data, 'components/header', 'components/footer');
    }

}
