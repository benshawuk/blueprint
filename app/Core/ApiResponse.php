<?php

/*
 * API Response Handler
 * Standardized JSON response formatting for REST API endpoints
 *
 * Usage:
 * ApiResponse::success($data, $message, $statusCode);
 * ApiResponse::error($message, $errors, $statusCode);
 */

namespace App\Core;

class ApiResponse {

    /**
     * Send a successful JSON response
     *
     * @param mixed $data - The data payload to return
     * @param string $message - Success message
     * @param int $statusCode - HTTP status code (default 200)
     */
    public static function success($data = null, $message = 'Success', $statusCode = 200) {

        http_response_code($statusCode);
        header('Content-Type: application/json');

        $response = [
            'success' => true,
            'message' => $message
        ];

        // Only include data key if data is provided
        if ($data !== null) {
            $response['data'] = $data;
        }

        try {
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            http_response_code(500);
            echo '{"success":false,"message":"JSON encoding error"}';
        }
        exit;
    }


    /**
     * Send an error JSON response
     *
     * @param string $message - Error message
     * @param mixed $errors - Array of detailed errors or single error string
     * @param int $statusCode - HTTP status code (default 400)
     */
    public static function error($message = 'An error occurred', $errors = null, $statusCode = 400) {

        http_response_code($statusCode);
        header('Content-Type: application/json');

        $response = [
            'success' => false,
            'message' => $message
        ];

        // Include errors if provided
        if ($errors !== null) {
            // If errors is a string, wrap it in an array
            if (is_string($errors)) {
                $response['error'] = $errors;
            } else {
                $response['errors'] = $errors;
            }
        }

        try {
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            http_response_code(500);
            echo '{"success":false,"message":"JSON encoding error"}';
        }
        exit;
    }


    /**
     * Send a validation error response (422 Unprocessable Entity)
     *
     * @param array $errors - Array of validation errors
     * @param string $message - Optional custom message
     */
    public static function validationError($errors, $message = 'Validation failed') {
        self::error($message, $errors, 422);
    }


    /**
     * Send an unauthorized response (401)
     *
     * @param string $message - Optional custom message
     */
    public static function unauthorized($message = 'Unauthorized') {
        self::error($message, 'Invalid or missing API credentials', 401);
    }


    /**
     * Send a forbidden response (403)
     *
     * @param string $message - Optional custom message
     */
    public static function forbidden($message = 'Forbidden') {
        self::error($message, 'You do not have permission to access this resource', 403);
    }


    /**
     * Send a not found response (404)
     *
     * @param string $message - Optional custom message
     */
    public static function notFound($message = 'Resource not found') {
        self::error($message, null, 404);
    }


    /**
     * Send a conflict response (409) - typically for duplicate resources
     *
     * @param string $message - Error message
     * @param string $error - Specific conflict error
     */
    public static function conflict($message, $error = null) {
        self::error($message, $error, 409);
    }


    /**
     * Send a created response (201) - for successful resource creation
     *
     * @param mixed $data - The created resource data
     * @param string $message - Success message
     */
    public static function created($data, $message = 'Resource created successfully') {
        self::success($data, $message, 201);
    }


    /**
     * Send a no content response (204) - for successful deletions
     */
    public static function noContent() {
        http_response_code(204);
        exit;
    }


    /**
     * Send a server error response (500)
     *
     * @param string $message - Error message
     * @param mixed $error - Error details (only shown in dev mode)
     */
    public static function serverError($message = 'Internal server error', $error = null) {

        // Only show error details in dev environment
        $showDetails = (ENV_NAME === 'dev');

        $errorDetails = $showDetails ? $error : null;

        self::error($message, $errorDetails, 500);
    }


    /**
     * Send a too many requests response (429) - for rate limiting
     *
     * @param string $message - Error message
     * @param int $retryAfter - Seconds to wait before retry
     */
    public static function tooManyRequests($message = 'Too many requests', $retryAfter = 3600) {

        http_response_code(429);
        header('Content-Type: application/json');
        header("Retry-After: {$retryAfter}");

        $response = [
            'success' => false,
            'message' => $message,
            'retry_after' => $retryAfter
        ];

        try {
            echo json_encode($response, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            http_response_code(500);
            echo '{"success":false,"message":"JSON encoding error"}';
        }
        exit;
    }

}

