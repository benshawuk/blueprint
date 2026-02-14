<?php

/*
 * API class - Generic HTTP client for sending API requests to external systems
 *
 * Usage:
 * $api = new \App\Classes\Api('https://api.example.com/', 'your-bearer-token');
 * $response = $api->apiNow('endpoint', 'POST', json_encode($data));
 */

// Set current namespace (matches folder structure)
namespace App\Classes;

class Api {

    // API config - passed via constructor or set manually
    public $url;
    public $token;

    public function __construct($baseUrl = '', $bearerToken = '') {
        $this->url = $baseUrl;
        $this->token = $bearerToken;
    }


    /**
     * Send API request immediately
     *
     * @param string $apiCmd API command/endpoint to append to base URL
     * @param string $apiReqType HTTP method (GET, POST, PUT, DELETE, etc.)
     * @param string $apiBody Request body (typically JSON)
     * @return object|null Decoded JSON response or null on failure
     */
    public function apiNow($apiCmd, $apiReqType, $apiBody) {

        // Initialise Curl and set parameters
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $this->url . $apiCmd,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 45,     // seconds (timeout)
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => $apiReqType,
            CURLOPT_POSTFIELDS => $apiBody,
            CURLOPT_HTTPHEADER => array(
            "Authorization: Bearer {$this->token}",
            "Content-Type: application/json"
            ),
        ));

        // Get response from Curl
        $response = curl_exec($curl);

        // Check for curl errors
        if (curl_errno($curl)) {
            $error = curl_error($curl);
            error_log('API curl error: ' . $error);
            return (object) ['error' => true, 'message' => $error];
        }

        // Check HTTP status code
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        // Only JSON-decode if response is a non-empty string
        $result = null;
        if (is_string($response) && $response !== '') {
            $result = json_decode($response);
        }

        // Flag non-2xx responses
        if ($httpCode < 200 || $httpCode >= 300) {
            if (!is_object($result)) {
                $result = new \stdClass();
            }
            $result->error = true;
            $result->http_code = $httpCode;
        }

        // Return result
        return $result;
    }


}
