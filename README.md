# BluePrint

A lightweight PHP MVC micro-framework for rapid web application development. Comes with routing, database abstraction, queue systems, API authentication, and session management out of the box.

I first starting making Blueprint at some point before 2020 (inspired by Codeigniter and Laravel) and it has since been used in various production environments, so is well battle tested and improved over the years.
Feel free to use it (MIT) and/or contribute any fixes/features if you wish.

## Requirements

- PHP 8.4+ (PDO/MySQL, libsodium, mbstring, curl)
- MySQL / MariaDB 8.0+
- Composer

## Installation

```bash
git clone https://github.com/benshawuk/blueprint.git && cd blueprint

composer install

# Create your environment config
cp app/Config/template.php app/Config/dev.php
# Edit dev.php with your database credentials, SMTP settings, etc.

# Create database and import schema
mysql -u root -p -e "CREATE DATABASE blueprint CHARACTER SET utf8mb4;"
mysql -u root -p blueprint < install/blueprint_structure.sql
```

Point your web server at `public/` and route all requests to `public/index.php`. A `Caddyfile` is included if you use Caddy.

## Project Structure

```
public/index.php            Entry point — bootstraps framework, runs Router
app/
  bootstrap.php             Loads config, autoloader, helpers, environment
  Config/
    core.php                Framework constants (APPROOT, LOGPATH, etc.)
    template.php            Environment config template → copy to dev.php / prod.php
    front.php               CDN/asset URLs
    routes.php              Default controller and static route overrides
  Core/                     Router, base Controller, Model, ApiResponse, Email, Sms, etc.
  Controllers/              Your controllers
  Models/                   Your models
  Classes/                  Session, AdminSession, API client
  Middleware/               API authentication
  Helpers/                  Global functions (encrypt, logger, redirect, dd, etc.)
  Views/                    PHP templates (pages/, components/, admin/, errors/)
  Scripts/                  CLI background jobs (queue processing, etc.)
install/
  blueprint_structure.sql   Database schema
  install.sh                Amazon Linux 2023 deployment script
tests/                      PHPUnit + Playwright tests
```

Full documentation is available in `install/documentation/`.

## Routing

URLs map to controllers automatically: `/controller/method/param1/param2`

```
/                    → Home::index()
/about               → Home::about()
/blog/post/5         → Blog::post(5)
/api/items           → Api::items()
```

Static route overrides can be defined in `app/Config/routes.php`:

```php
$staticRoutes = [
    'admin' => 'Admin/login',
    'api'   => 'Api/index',
];
```

## MVC Basics

### Controller

```php
namespace App\Controllers;
use App\Core\Controller;

class Blog extends Controller
{
    public function posts()
    {
        $posts = $this->model('Post')->getAll();
        $data = (object) ['posts' => $posts];
        $this->view('pages/blog', $data, 'components/header', 'components/footer');
    }

    public function post($id)
    {
        $post = $this->model('Post')->getById($id);
        if (!$post) {
            $this->denyParams404([$id]);
        }
        $data = (object) ['post' => $post];
        $this->view('pages/post', $data, 'components/header', 'components/footer');
    }
}
```

### Model

Models extend a PDO wrapper with `query()`, `bind()`, `execute()`, `fetch()`, `fetchAll()`, and transaction support.

```php
namespace App\Models;
use App\Core\Model;

class Post extends Model
{
    public function getAll()
    {
        $this->query("SELECT * FROM posts ORDER BY created_at DESC");
        return $this->fetchAll();
    }

    public function getById($id)
    {
        $this->query("SELECT * FROM posts WHERE id = :id");
        $this->bind(':id', $id);
        return $this->fetch();
    }

    public function create($title, $body)
    {
        $this->query("INSERT INTO posts (title, body) VALUES (:title, :body)");
        $this->bind(':title', $title);
        $this->bind(':body', $body);
        $this->execute();
        return $this->lastInsertId();
    }
}
```

### View

Views are plain PHP files in `app/Views/`. Data is available via `$data`:

```php
<!-- app/Views/pages/blog.php -->
<?php foreach ($data->posts as $post) : ?>
    <article>
        <h2><?= htmlspecialchars($post->title) ?></h2>
        <p><?= htmlspecialchars($post->body) ?></p>
    </article>
<?php endforeach; ?>
```

## Configuration

Environment is auto-detected and the matching config file is loaded:

| Condition               | Environment | Config file           |
| ----------------------- | ----------- | --------------------- |
| macOS                   | `dev`       | `app/Config/dev.php`  |
| Subdomain ending `-stg` | `stg`       | `app/Config/stg.php`  |
| Everything else         | `prod`      | `app/Config/prod.php` |

Copy `template.php` to create each environment's config. It contains database credentials, SMTP settings, encryption keys, and more.

## API Support

### Authentication

API endpoints are protected with Bearer token authentication. The `ApiAuth` middleware validates tokens against the `api_keys` table, checks IP whitelists, enforces rate limits, and logs usage.

```php
$auth = new \App\Middleware\ApiAuth();
$result = $auth->authenticate(); // exits with 401/403 if invalid
// $result->client, $result->key_info available on success
```

### Rate Limiting

Per-key sliding-window rate limiting (requests per hour) with file-based caching to reduce database load.

### Standardised Responses

```php
use App\Core\ApiResponse;

ApiResponse::success($data, 'Items retrieved');    // 200
ApiResponse::created($data);                       // 201
ApiResponse::validationError(['name' => 'Required']); // 422
ApiResponse::unauthorized();                       // 401
ApiResponse::notFound();                           // 404
ApiResponse::tooManyRequests();                    // 429
ApiResponse::serverError();                        // 500
```

## Queue System

Built-in queues for emails, SMS, and generic jobs. All are stored in the database and processed by background scripts.

```php
// Email — queues and triggers background processing
$email = new \App\Core\Email();
$email->send($to, $subject, $body);

// SMS
$sms = new \App\Core\Sms();
$sms->send($phoneNumber, $message);

// Generic job
$queue = $this->model('Queue');
$queue->addJob('send_notification', json_encode($payload), 3); // 3 max attempts
```

Queue processing runs via `app/Scripts/Queue.php`, triggered automatically or via cron:

```bash
* * * * * php /path/to/app/Scripts/Queue.php >> /path/to/logs/Queue-output.txt 2>&1
```

## Sessions & CSRF

```php
$session = new \App\Classes\Session();

$session->set('key', 'value');
$session->get('key');
$session->loggedIn();

// CSRF protection (supports multiple tabs)
$token = $session->generateCsrfToken();
$session->validateCsrfToken($_POST['csrf_token']);
```

## Encryption

Encrypt and decrypt sensitive data with libsodium:

```php
$encrypted = encrypt('sensitive data');
$decrypted = decrypt($encrypted);
```

Set `HEXKEY` in your environment config. Generate one with:

```php
echo bin2hex(sodium_crypto_secretbox_keygen());
```

## Testing

```bash
# PHPUnit
composer test

# Playwright e2e (requires Node.js 18+)
npx playwright install   # first time only
npm test
```

Tests use a separate `blueprint_test` database configured in `app/Config/test.php`.

## Deployment

An Amazon Linux 2023 install script is included:

```bash
sudo bash install/install.sh
```

For other environments, ensure:

1. All requests route to `public/index.php`
2. `logs/` and `app/cache/` directories are writable
3. Database is created and schema imported

## License

MIT License. See [LICENSE](LICENSE) for details.
