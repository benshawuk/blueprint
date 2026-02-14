# API & Authentication

Blueprint includes a full API authentication system with Bearer tokens, rate limiting, IP whitelisting, and audit logging.

## Generating API Keys

Use the CLI script to generate keys:

```bash
# Generate a key and display it (not stored)
php app/Scripts/GenerateApiKey.php

# Generate a key and store it in the database
php app/Scripts/GenerateApiKey.php "Client Name" "Key Name"
```

The script outputs the raw API key. **Save it immediately** — the key is hashed before storage and cannot be retrieved later.

Example output:

```
API Key: a1b2c3d4e5f6...  (64 hex characters)
Authorization Header: Bearer a1b2c3d4e5f6...
```

## How API Keys Work

1. A 64-character hex key is generated using `random_bytes(32)`
2. The key is hashed with SHA-256 before being stored in the `api_keys` table
3. When a request comes in, the Bearer token is hashed and compared against stored hashes
4. Comparison uses `hash_equals()` to prevent timing attacks

The raw key is never stored — only the SHA-256 hash.

## Using the API

Send the API key as a Bearer token in the `Authorization` header:

```bash
curl -X GET https://example.com/api/items \
  -H "Authorization: Bearer your-api-key-here"
```

## Protecting Endpoints

Use the `ApiAuth` middleware in your controller to protect endpoints:

```php
use App\Middleware\ApiAuth;
use App\Core\ApiResponse;

public function items() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Require authentication for writes
        $auth = new ApiAuth();
        $auth->authenticate();  // Exits with 401/403/429 on failure

        // Access the authenticated client
        $client = $auth->getClient();
        // $client->name — client name from api_keys table

        $input = json_decode(file_get_contents('php://input'), true);
        // Process the request...
        ApiResponse::created($result);
    }
}
```

`authenticate()` halts execution with an appropriate error response if authentication fails. If it returns, the request is authenticated.

## Authentication Flow

When `authenticate()` is called, it performs these checks in order:

1. **Extract token** — looks for `Authorization: Bearer <token>` header
2. **Validate key** — hashes the token with SHA-256 and queries the database
3. **Check enabled** — verifies the key is not disabled
4. **Check expiration** — verifies `expires_at` hasn't passed (if set)
5. **Check IP whitelist** — verifies the client's IP is allowed
6. **Check rate limit** — verifies the client hasn't exceeded their hourly limit
7. **Log request** — records the request for rate limiting
8. **Update usage** — updates `last_used_at` and `usage_count`

If any check fails, an appropriate JSON error is returned and execution stops.

## API Key Properties

Each API key has these configurable properties in the `api_keys` table:

| Column | Description | Default |
|--------|-------------|---------|
| `client_name` | Client identifier | Required |
| `key_name` | Friendly name for the key | Required |
| `enabled` | Enable/disable the key | `1` (enabled) |
| `ip_whitelist` | Allowed IPs (comma-separated) or `'*'` for all | `'*'` |
| `rate_limit` | Max requests per hour (`0` or `NULL` for unlimited) | `1000` |
| `permissions` | JSON permissions object (reserved for future use) | `NULL` |
| `expires_at` | Expiration date/time (`NULL` for never) | `NULL` |

## IP Whitelisting

Control which IPs can use each key:

- `'*'` — allow all IPs (default)
- `'192.168.1.100'` — single IP
- `'192.168.1.100,10.0.0.5'` — multiple IPs (comma-separated)
- `'192.168.1.0/24'` — CIDR range

The middleware handles proxy detection automatically. It only trusts `X-Forwarded-For` headers from known trusted proxies (localhost and private network ranges by default).

## Rate Limiting

Rate limiting uses a sliding-window algorithm:

1. Each API request is logged in the `rate_limit_log` table
2. When checking, the system counts requests from the past hour
3. If the count meets or exceeds the key's `rate_limit`, the request is blocked with HTTP 429

A file-based cache (30-second TTL) reduces database load for rate limit checks.

Set `rate_limit` to `0` or `NULL` to disable rate limiting for a specific key.

Rate-limited responses include a `Retry-After` header (in seconds).

## API Response Format

All API endpoints should use `ApiResponse` for consistent JSON formatting:

```php
use App\Core\ApiResponse;

// Success responses
ApiResponse::success($data, 'Items retrieved');           // 200
ApiResponse::created($data, 'Item created');              // 201
ApiResponse::noContent();                                  // 204

// Error responses
ApiResponse::error('Something went wrong');                // 400
ApiResponse::validationError(['name' => 'Required']);      // 422
ApiResponse::unauthorized('Invalid API key');               // 401
ApiResponse::forbidden('Access denied');                    // 403
ApiResponse::notFound('Item not found');                    // 404
ApiResponse::conflict('Item already exists');               // 409
ApiResponse::tooManyRequests('Rate limit exceeded');        // 429
ApiResponse::serverError('Internal error');                 // 500
```

### Response structure

Success:

```json
{
    "success": true,
    "message": "Items retrieved",
    "data": [ ... ]
}
```

Error:

```json
{
    "success": false,
    "message": "Validation failed",
    "errors": {
        "name": "Name is required"
    }
}
```

## Audit Logging

All API authentication events are logged to files in `app/logs/`:

| Log File | Events |
|----------|--------|
| `api-requests.txt` | All authentication attempts (success and failure) |
| `api-rate-limit.txt` | Rate limit exceeded events |
| `api-ip-blocks.txt` | IP whitelist block events |

## Making External API Calls

The `Api` class (`app/Classes/Api.php`) is a cURL-based HTTP client for calling external APIs:

```php
use App\Classes\Api;

$api = new Api('https://api.example.com', 'optional-bearer-token');
$response = $api->apiNow('/users', 'GET', '');

if (isset($response->error) && $response->error) {
    // Handle error
    echo $response->message;
} else {
    // Use response data
    echo $response->name;
}
```

Parameters:
- `$apiCmd` — the endpoint path (appended to base URL)
- `$apiReqType` — HTTP method (`GET`, `POST`, `PUT`, `DELETE`)
- `$apiBody` — request body (typically JSON string)

The client sets a 45-second timeout and follows up to 10 redirects.
