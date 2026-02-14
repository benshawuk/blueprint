# Routing

Blueprint uses a convention-based routing system. URLs map directly to controller classes and their methods.

## URL Format

```
/controller/method/param1/param2/...
```

| URL | Controller | Method | Parameters |
|-----|-----------|--------|------------|
| `/` | Home | index | — |
| `/about` | Home | about | — |
| `/api` | Api | index | — |
| `/api/items` | Api | items | — |
| `/api/item/5` | Api | item | 5 |
| `/admin/login` | Admin | login | — |

## Defaults

If no controller is specified in the URL, the router uses `Home`. If no method is specified, it uses `index`. These defaults are configurable in `app/Config/routes.php`:

```php
$defaultController = 'Home';
$defaultMethod = 'index';
```

## Static Routes

Static routes let you override the convention-based routing for specific URL paths. Define them in `app/Config/routes.php`:

```php
$staticRoutes = [
    'admin' => 'Admin/login',   // /admin → Admin controller, login method
    'api'   => 'Api/index',     // /api   → Api controller, index method
];
```

When a URL's first segment matches a static route key, the router uses the mapped controller and method instead of the convention-based lookup.

## How Routing Works

1. The URL is extracted from `REQUEST_URI` and sanitised
2. Static routes are checked first — if matched, the mapped controller/method is used
3. The first URL segment becomes the controller name
4. The router checks that a matching file exists in `app/Controllers/`
5. The second segment becomes the method name
6. The router verifies the method exists, is public, and is not a magic method (`__construct`, etc.)
7. Remaining segments are passed as parameters to the method
8. If the controller or method doesn't exist, a 404 response is returned

## Parameters

URL segments after the controller and method are passed as arguments to the controller method:

```php
// URL: /api/item/42
// Calls: Api::item('42')

public function item($id = null) {
    // $id is '42'
}
```

Multiple parameters work the same way:

```php
// URL: /reports/view/2024/monthly
// Calls: Reports::view('2024', 'monthly')

public function view($year, $type) {
    // ...
}
```

## Blocking Extra Parameters

If a page shouldn't accept URL parameters (e.g. static pages), use `denyParams404()` in your controller method:

```php
public function about() {
    $this->denyParams404(func_get_args());
    // Render page...
}
```

This returns a 404 if any extra segments are in the URL, preventing URLs like `/about/something` from loading your about page.

## Security

The router enforces several security rules:

- Only **public** methods can be dispatched — private/protected methods are unreachable via URL
- **Magic methods** (starting with `__`) are blocked entirely
- URLs are sanitised with `FILTER_SANITIZE_URL`
- Controller file existence is verified before instantiation
- Method existence and visibility are checked via `ReflectionMethod`
