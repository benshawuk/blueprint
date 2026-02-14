<?php

/*
 * Admin Controller
 * Admin panel login, dashboard, and management
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Classes\AdminSession;

class Admin extends Controller {

    /**
     * Admin login page
     */
    public function login() {

        // Instantiate admin session
        $admin = new AdminSession();

        // Validate posted credentials
        $admin->postValidate();

        // If already logged in, redirect to dashboard
        if ($admin->adminIsLoggedIn()) {
            redirect('admin/dashboard');
            return;
        }

        // Pass login attempt error and CSRF token to view
        $data = (object) [
            'title' => 'Admin Login',
            'loginAttempt' => $admin->loginAttempt,
            'csrfToken' => $admin->generateCsrfToken()
        ];

        // Render login view
        $this->view('admin/login', $data, 'admin/components/header', 'admin/components/footer');
    }

    /**
     * Admin dashboard
     */
    public function dashboard() {

        // Check admin is logged in
        $admin = new AdminSession();
        if (!$admin->adminIsLoggedIn()) {
            redirect('admin');
            return;
        }

        $data = (object) [
            'title' => 'Dashboard',
            'csrfToken' => $admin->generateCsrfToken()
        ];

        $this->view('admin/dashboard', $data, 'admin/components/header', 'admin/components/footer');
    }

    /**
     * Admin logout
     */
    public function logout() {

        $admin = new AdminSession();

        // Require POST with valid CSRF token
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['csrf_token']) || !$admin->validateCsrfToken($_POST['csrf_token'])) {
            redirect('admin/dashboard');
            return;
        }

        // Kill session and redirect
        $admin->kill();
        redirect('admin');
    }

}
