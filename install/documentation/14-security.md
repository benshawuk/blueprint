# Security

Blueprint includes several security features built into the framework.

## SQL Injection Prevention

All database queries use PDO prepared statements with parameter binding:

```php
$this->query('SELECT * FROM users WHERE id = :id');
$this->bind(':id', $userInput);
$user = $this->fetch();
```

Never concatenate user input into SQL strings. Always use `bind()`.

## CSRF Protection

Forms should include a CSRF token to prevent cross-site request forgery:

```php
$session = new Session();
$token = $session->generateCsrfToken();
```

```html
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= $token ?>">
    <!-- fields -->
</form>
```

Validate on submission:

```php
if (!$session->validateCsrfToken($_POST['csrf_token'])) {
    // Reject the request
}
```

The system supports multiple concurrent tokens for multi-tab browsing.

## Password Hashing

Passwords are hashed with bcrypt using PHP's built-in functions:

```php
// Hashing (when setting a password)
$hash = password_hash($password, PASSWORD_DEFAULT);

// Verification (when checking a password)
$valid = password_verify($inputPassword, $storedHash);
```

The admin login uses constant-time comparison (`hash_equals()`) for the username check to prevent timing attacks.

## API Key Security

- Keys are generated with `random_bytes(32)` (cryptographically secure)
- Only the SHA-256 hash is stored in the database
- Token comparison uses `hash_equals()` for constant-time comparison
- Keys support expiration dates, IP whitelisting, and rate limiting

## Encryption

The `encrypt()` and `decrypt()` helpers use libsodium (XSalsa20-Poly1305):

```php
$encrypted = encrypt('sensitive data');
$original = decrypt($encrypted);
```

- Each encryption uses a unique random nonce
- Provides both confidentiality and authenticity (authenticated encryption)
- Key material is zeroed from memory after use with `sodium_memzero()`

## XSS Prevention

Always escape output in views:

```php
<?= htmlspecialchars($data->userInput) ?>
```

API responses use `json_encode()` which automatically escapes HTML entities in JSON output.

## Session Security

Session cookies are configured with secure defaults:

- `HttpOnly: true` — not accessible via JavaScript
- `Secure: true` — only sent over HTTPS
- `SameSite: Lax` — prevents CSRF via cross-site requests (or `None` for iframe support)
- `Lifetime: 0` — expires when browser closes

## Rate Limiting

API endpoints can be rate-limited per key:

- Sliding window algorithm (requests in the last hour)
- Configurable per API key
- Returns HTTP 429 with `Retry-After` header when exceeded
- Logged to `api-rate-limit.txt`

## IP Whitelisting

API keys can restrict access to specific IPs:

- Single IPs, comma-separated lists, or CIDR ranges
- Handles reverse proxies with trusted proxy detection
- Only trusts `X-Forwarded-For` from known private networks
- Blocked requests logged to `api-ip-blocks.txt`

## Request Routing Security

- Only public controller methods are accessible via URL
- Magic methods (`__construct`, `__destruct`, etc.) are blocked
- URLs are sanitised with `FILTER_SANITIZE_URL`
- Controller and method existence verified before dispatch

## Iframe Embedding Control

Configurable via `IFRAME_ALLOWED_DOMAINS`:

- Empty string: `X-Frame-Options: SAMEORIGIN`
- Specific domains: `Content-Security-Policy: frame-ancestors` with listed domains
- `'*'`: allows embedding from any origin

## Error Information Leakage

- Development: full error details shown (Whoops)
- Production: generic error page, details logged to file only
- API `serverError()` responses only include error details in dev mode
