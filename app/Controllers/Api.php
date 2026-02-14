<?php

/*
 * API Controller
 * REST API endpoints for external access
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\ApiResponse;

class Api extends Controller {

    /**
     * API index - return API info
     */
    public function index() {

        $data = [
            'name' => 'BluePrint API',
            'version' => FW_VERS,
            'endpoints' => [
                'GET /api/items' => 'List all items',
                'GET /api/item/{id}' => 'Get a single item',
                'POST /api/items' => 'Create a new item (requires API key)',
            ]
        ];

        ApiResponse::success($data, 'BluePrint API');
    }

    /**
     * Items endpoint
     * GET: List all items
     * POST: Create a new item (authenticated)
     */
    public function items() {

        $method = $_SERVER['REQUEST_METHOD'];

        if ($method === 'GET') {

            // Get all items
            $items = $this->model('Example')->getAll();
            ApiResponse::success($items, 'Items retrieved');

        } elseif ($method === 'POST') {

            // Authenticate API request
            $auth = new \App\Middleware\ApiAuth();
            $auth->authenticate();

            // Read and decode JSON body
            $json = file_get_contents('php://input');
            $input = json_decode($json, true);

            if (!$input) {
                ApiResponse::error('Invalid JSON body', null, 400);
            }

            // Validate required fields
            if (empty($input['title'])) {
                ApiResponse::validationError(['title' => 'Title is required']);
            }

            // Prepare data
            $data = [
                'title' => $input['title'],
                'description' => $input['description'] ?? '',
                'status' => $input['status'] ?? 'active'
            ];

            // Create item
            $id = $this->model('Example')->create($data);
            $data['id'] = $id;

            ApiResponse::created($data, 'Item created successfully');

        } else {
            ApiResponse::error('Method not allowed', null, 405);
        }
    }

    /**
     * Single item endpoint
     * GET: Retrieve item by ID
     */
    public function item($id = null) {

        if (!$id) {
            ApiResponse::error('Item ID is required', null, 400);
        }

        $item = $this->model('Example')->getById($id);

        if (!$item) {
            ApiResponse::notFound('Item not found');
        }

        ApiResponse::success($item, 'Item retrieved');
    }

}
