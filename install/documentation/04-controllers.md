# Controllers

Controllers handle incoming requests. They live in `app/Controllers/` and extend the base `App\Core\Controller` class.

## Creating a Controller

Create a new PHP file in `app/Controllers/`. The filename must match the class name.

```php
<?php
// app/Controllers/Products.php

namespace App\Controllers;

use App\Core\Controller;

class Products extends Controller {

    public function index() {
        $products = $this->model('Product')->getAll();
        $data = (object) ['products' => $products];
        $this->view('products/index', $data, 'components/header', 'components/footer');
    }

    public function show($id = null) {
        if (!$id) {
            $this->view('errors/404');
            return;
        }
        $product = $this->model('Product')->getById($id);
        $data = (object) ['product' => $product];
        $this->view('products/show', $data, 'components/header', 'components/footer');
    }
}
```

This controller is now accessible at:
- `GET /products` calls `index()`
- `GET /products/show/5` calls `show('5')`

## Base Controller Methods

### `model($name)`

Load a model by name. Returns an instance of the model class.

```php
$users = $this->model('User');
$allUsers = $users->getAllUsers();
```

Models are loaded from the `App\Models` namespace.

### `view($view, $data, $header, $footer)`

Render a view file. All parameters except `$view` are optional.

```php
// Simple view, no data
$this->view('pages/about');

// View with data
$data = (object) ['title' => 'Hello'];
$this->view('pages/index', $data);

// View with header and footer
$this->view('pages/index', $data, 'components/header', 'components/footer');
```

- `$view` — path relative to `app/Views/` (without `.php` extension)
- `$data` — an object accessible as `$data` inside the view
- `$header` — optional header view path
- `$footer` — optional footer view path

The rendering order is: header, main view, footer.

### `denyParams404($params)`

Return a 404 if the URL has unexpected parameters. Useful for pages that shouldn't accept extra URL segments.

```php
public function about() {
    $this->denyParams404(func_get_args());
    $this->view('pages/about', '', 'components/header', 'components/footer');
}
```

### `maintenanceCheck()`

Check if the site is in maintenance mode (via the `maintenance_mode` setting). If enabled, the maintenance page is displayed and execution stops.

```php
public function index() {
    $this->maintenanceCheck();
    // Normal page logic...
}
```

## Handling HTTP Methods

Check `$_SERVER['REQUEST_METHOD']` to handle different HTTP methods:

```php
public function items() {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // List items
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Create item
    }
}
```

## API Controllers

For API endpoints that return JSON instead of HTML, use `ApiResponse`:

```php
<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\ApiResponse;
use App\Middleware\ApiAuth;

class Api extends Controller {

    public function items() {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $items = $this->model('Example')->getAll();
            ApiResponse::success($items, 'Items retrieved');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Authenticate first
            $auth = new ApiAuth();
            $auth->authenticate();

            $input = json_decode(file_get_contents('php://input'), true);
            $id = $this->model('Example')->create($input);
            ApiResponse::created(['id' => $id]);
        }
    }
}
```

## Built-in Controllers

| Controller | Purpose | URL |
|-----------|---------|-----|
| `Home` | Public pages (index, about) | `/`, `/about` |
| `Admin` | Admin login, dashboard, logout | `/admin`, `/admin/dashboard`, `/admin/logout` |
| `Api` | REST API endpoints | `/api`, `/api/items`, `/api/item/{id}` |
| `Errors` | Error pages (404, 500) | Dispatched by the router |
