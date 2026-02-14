# Views

Views are PHP template files that handle presentation. They live in `app/Views/`.

## Directory Structure

```
app/Views/
├── pages/                 Public-facing pages
│   ├── index.php
│   └── about.php
├── admin/                 Admin panel
│   ├── login.php
│   ├── dashboard.php
│   └── components/
│       ├── header.php
│       ├── navbar.php
│       └── footer.php
├── components/            Shared page components
│   ├── header.php
│   └── footer.php
├── errors/                Error pages
│   ├── 404.php
│   ├── 500.php
│   └── maintenance.php
└── modules/               Reusable view modules
    ├── datatable.php
    └── form_open.php
```

## Rendering a View

From a controller, call `$this->view()`:

```php
// Just the view
$this->view('pages/about');

// With data
$data = (object) ['title' => 'Products', 'items' => $items];
$this->view('pages/products', $data);

// With header and footer
$this->view('pages/products', $data, 'components/header', 'components/footer');
```

The view path is relative to `app/Views/` without the `.php` extension.

## Accessing Data

Data passed from the controller is available in the view as `$data`:

```php
<!-- Controller -->
$data = (object) [
    'title'    => 'All Products',
    'products' => $products,
    'count'    => count($products)
];
$this->view('pages/products', $data, 'components/header', 'components/footer');
```

```php
<!-- app/Views/pages/products.php -->
<h1><?= htmlspecialchars($data->title) ?></h1>
<p><?= $data->count ?> product<?= plural($data->count) ?> found.</p>

<?php foreach ($data->products as $product): ?>
    <div>
        <h2><?= htmlspecialchars($product->name) ?></h2>
        <p><?= htmlspecialchars($product->description) ?></p>
    </div>
<?php endforeach; ?>
```

## Headers and Footers

Headers and footers wrap the main view content. The rendering order is:

1. Header view (if provided)
2. Main view
3. Footer view (if provided)

Typically the header includes the `<html>`, `<head>`, and opening `<body>` tags, while the footer closes them.

The `$data` object is available in header and footer views too, so you can use it for page titles and other shared content.

## Modules

Files in `app/Views/modules/` are auto-loaded during bootstrap. They typically define reusable PHP functions for common HTML patterns:

```php
<!-- app/Views/modules/form_open.php -->
<?php
function form_open($action, $method = 'POST') {
    echo '<form action="' . $action . '" method="' . $method . '">';
}
?>
```

Use them in any view:

```php
<?php form_open('/products/create'); ?>
    <input type="text" name="name">
    <button type="submit">Create</button>
</form>
```

## Constants Available in Views

All framework constants are available in views. Common ones:

```php
<?= SITENAME ?>          <!-- Site name from config -->
<?= BASEURL ?>           <!-- Full base URL -->
<?= FW_VERS ?>           <!-- Framework version -->
<?= TAILWIND_CSS ?>      <!-- Tailwind CDN URL -->
<?= HTMX ?>              <!-- HTMX library URL -->
<?= FONTS ?>             <!-- Google Fonts URL -->
```

## Frontend Stack

The default views use:

- **Tailwind CSS** — utility-first CSS framework (CDN for development)
- **HTMX** — optional SPA-style navigation without JavaScript (controlled by `HTMX_BOOST` config)
- **Google Fonts** — Inter font family

These are loaded via CDN URLs defined in `app/Config/front.php`.

The admin panel uses:
- **jQuery** and **DataTables** for table management
- Separate CSS/JS assets defined in the admin header

## HTMX Boost

When `HTMX_BOOST` is enabled in your config, the header view adds `hx-boost="true"` to the `<body>` tag. This makes all internal links behave like a single-page app — only the body content swaps, without full page reloads.

## XSS Prevention

Always escape user-generated content in views with `htmlspecialchars()`:

```php
<!-- Safe -->
<p><?= htmlspecialchars($data->userInput) ?></p>

<!-- Unsafe — vulnerable to XSS -->
<p><?= $data->userInput ?></p>
```

Constants and framework-generated values (like `SITENAME`) don't need escaping since they're set in configuration, but any data that originates from user input or database records should be escaped.
