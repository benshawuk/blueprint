<?php

/*
 * Set Admin session
 * Get and set admin related session data
 */

 // Set current namespace (matches folder structure)
namespace App\Classes;


class AdminSession extends Session {

    private $fixedUser = FIXED_ADMIN_USER;

    // FIXED_ADMIN_PASS should be generated with: password_hash($password, PASSWORD_DEFAULT)
    private $fixedPass = FIXED_ADMIN_PASS;
    public $loginAttempt = "";
    private $loginErrorWording = "Please enter valid username and password";


    public function __construct() {
        
		// Initiate session
        $this->startSession();
    }


    // Validate data posted to Username and Password fields
    public function postValidate() {

        // Declare
        $userName=""; $passWord="";

        // Check brute force throttle
        $throttle = new LoginThrottle();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        if ($throttle->isThrottled($ip)) {
            $minutes = ceil($throttle->getRemainingCooldown($ip) / 60);
            $this->loginAttempt = "Too many failed attempts. Please try again in {$minutes} minute(s).";
            return false;
        }

        // Has post data been submitted?
        if (isset($_POST['username']) && isset($_POST['password'])) {

            // Validate CSRF token
            if (!isset($_POST['csrf_token']) || !$this->validateCsrfToken($_POST['csrf_token'])) {
                $this->loginAttempt = "Invalid form submission. Please try again.";
                return false;
            }

            // Trim and pass to new strings
            $userName = trim($_POST['username']);
            $passWord = trim($_POST['password']);

            // If this wording gets as far as being seen, then the user has failed to authenticate
            $this->loginAttempt = $this->loginErrorWording;
        }

        // Validate login details
        if($this->validateLogin($userName, $passWord)) {

            // Clear throttle on successful login
            $throttle->clear($ip);

            // Regenerate session ID to prevent session fixation
            session_regenerate_id(true);

            // Successful, set flag
            $this->set("adminIsLoggedIn", 1);

            // Return true to confirm
            return true;
        }

        // Record failed attempt (only if credentials were actually submitted)
        if ($userName !== "" || $passWord !== "") {
            $throttle->recordFailure($ip);
        }

        // Otherwise, return false to deny login
        return false;
    }


    public function adminIsLoggedIn() {

        if($this->get("adminIsLoggedIn") == 1) { 
            return true; 
        }
        return false;
    }

    
    private function validateLogin($userName, $passWord) {

        // ** TBD - this function will be replaced by DB auth - temp solution **

        // Constant-time username comparison and bcrypt password verification
        if(hash_equals($this->fixedUser, $userName) && password_verify($passWord, $this->fixedPass)) {
            return true;
        }
    }

    
    

}