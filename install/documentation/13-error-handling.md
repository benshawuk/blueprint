# Error Handling & Logging

## Environment-Based Error Handling

Blueprint adjusts its error handling based on the current environment.

### Development

In `dev` mode, errors are displayed in full using **Whoops**:

- Detailed stack traces with source code context
- Variable inspection at each frame
- CLI errors use the plain text handler
- Full `error_reporting` enabled

### Production and Staging

In `prod` and `stg` modes:

- Errors are hidden from users
- A friendly error page is shown (`app/Views/errors/500.php`)
- Errors are logged to `app/logs/error-log.txt`
- Kint debugging is disabled

This prevents sensitive information (file paths, database credentials, stack traces) from leaking to end users.

## Logging

Use the `logger()` helper to write to log files:

```php
// Basic logging
logger('Something happened');

// Specify a log file
logger('Payment processed', 'payments.txt');

// Log complex data
logger(['user_id' => 42, 'action' => 'login'], 'auth.txt');

// Include a source label
logger('Connection failed', 'db-errors.txt', 'MySQL');
```

All log files are stored in `app/logs/`. Each entry includes a timestamp.

### Framework Log Files

| File | Contents |
|------|----------|
| `general-log.txt` | Default log — database errors, general messages |
| `error-log.txt` | PHP errors caught in production |
| `smtp-errors.txt` | Email sending errors |
| `api-requests.txt` | API authentication events |
| `api-rate-limit.txt` | Rate limit exceeded events |
| `api-ip-blocks.txt` | IP whitelist block events |
| `Script-{Name}-output.txt` | Background script output |

## Maintenance Mode

Enable maintenance mode through the `settings` table:

```sql
UPDATE settings SET value = '1' WHERE setting = 'maintenance_mode';
```

When enabled, `maintenanceCheck()` in the controller displays `app/Views/errors/maintenance.php` and stops execution.

```php
public function index() {
    $this->maintenanceCheck();
    // Normal logic — only reached if maintenance mode is off
}
```

## Error Pages

Custom error pages live in `app/Views/errors/`:

| File | Purpose |
|------|---------|
| `404.php` | Page not found |
| `500.php` | Internal server error |
| `maintenance.php` | Maintenance mode |

The router automatically shows the 404 page when a controller or method doesn't exist.

## Debugging Tools (Dev Only)

### Whoops

Automatically loaded in dev mode. Shows detailed error pages with:
- Full stack trace
- Source code at each frame
- Request details
- Environment variables

### Kint

Available in dev mode for debugging:

```php
d($variable);    // Dump with Kint
dd($variable);   // Dump and die
```

### Console Helper

Output debug data to the browser console:

```php
console($variable);
```

### dd Helper

Quick dump using `print_r()`:

```php
dd($variable);
```
