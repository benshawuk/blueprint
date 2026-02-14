# Sessions & Admin Panel

## Session Management

The `Session` class (`app/Classes/Session.php`) provides session handling with secure defaults.

### Basic Usage

```php
use App\Classes\Session;

$session = new Session();

// Set a value
$session->set('username', 'john');

// Get a value
$username = $session->get('username');

// Remove a value
$session->unset('username');

// Destroy the entire session
$session->kill();
```

### Authentication Checks

```php
$session = new Session();

// Check if a user object is in the session
if ($session->loggedIn()) {
    // User is logged in
}

// Check if username is set on the user object
if ($session->loggedInUser()) {
    // User has a username
}
```

### Cookie Configuration

Sessions use secure cookie settings by default:

| Setting | Value | Notes |
|---------|-------|-------|
| Lifetime | `0` | Expires when the browser closes |
| Path | `/` | Available across the entire site |
| HttpOnly | `true` | Not accessible via JavaScript |
| Secure | `true` | HTTPS only (when available) |
| SameSite | `Lax` | Or `None` if iframe embedding is enabled |

When `IFRAME_ALLOWED_DOMAINS` is configured (non-empty), `SameSite` is set to `None` and `Secure` is set to `true` to allow cookies in cross-site iframes.

## CSRF Protection

The session class includes built-in CSRF token management.

### Generating Tokens

```php
$session = new Session();
$token = $session->generateCsrfToken();
```

Use the token in forms:

```html
<form method="POST" action="/submit">
    <input type="hidden" name="csrf_token" value="<?= $session->generateCsrfToken() ?>">
    <!-- form fields -->
    <button type="submit">Submit</button>
</form>
```

### Validating Tokens

```php
$session = new Session();
$isValid = $session->validateCsrfToken($_POST['csrf_token']);

if (!$isValid) {
    // Token is invalid — reject the request
}
```

### Multi-Tab Support

The CSRF system supports multiple active tokens (up to 50 for admin, 5 for regular users). This allows forms to work correctly when users have multiple browser tabs open. Tokens are stored with timestamps and validated against session timeout.

## Admin Panel

The admin panel uses fixed credentials defined in your environment config.

### Setting Up Admin Credentials

In your environment config file (e.g. `app/Config/dev.php`):

```php
define('FIXED_ADMIN_USER', 'admin');
define('FIXED_ADMIN_PASS', '$2y$10$...');  // bcrypt hash
```

Generate a password hash:

```bash
php -r "echo password_hash('your-password', PASSWORD_DEFAULT) . PHP_EOL;"
```

### Admin Routes

| URL | Action |
|-----|--------|
| `/admin` | Login page |
| `/admin/dashboard` | Dashboard (requires login) |
| `/admin/logout` | Logout and redirect to login |

### How Admin Login Works

1. User visits `/admin` and sees the login form
2. Credentials are posted and validated:
   - Username is compared with `hash_equals()` (constant-time)
   - Password is verified with `password_verify()` (bcrypt)
3. On success, `adminIsLoggedIn` is set in the session and the user is redirected to the dashboard
4. On failure, an error message is displayed

### Protecting Admin Pages

In your controller, check the admin session:

```php
use App\Classes\AdminSession;

public function dashboard() {
    $session = new AdminSession();
    if (!$session->adminIsLoggedIn()) {
        redirect(BASEURL . '/admin/login');
        return;
    }
    // Render dashboard...
}
```

### Admin Frontend

The admin panel uses its own set of frontend libraries:

- **jQuery** — DOM manipulation
- **DataTables** — interactive sortable/searchable tables
- **Bootstrap 4** — admin layout styling

These are loaded via CDN URLs defined in `app/Config/front.php` (`ADMIN_CSS` and `ADMIN_JS`).
