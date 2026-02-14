# Helpers

Helpers are global functions available anywhere in the application. They live in `app/Helpers/` and are auto-loaded during bootstrap.

## logger

Log messages to a file.

```php
logger('User logged in', 'auth.txt');
logger(['action' => 'login', 'user' => 'john'], 'auth.txt', 'AuthController');
```

**Parameters:**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `$msg` | mixed | — | Message to log (strings, arrays, objects — anything) |
| `$logfile` | string | `'general-log.txt'` | Log filename (stored in `app/logs/`) |
| `$source` | string | `''` | Optional source label prepended to the message |

Complex data types (arrays, objects) are JSON-encoded before logging. Each entry is timestamped.

## encrypt / decrypt

Encrypt and decrypt strings using libsodium.

```php
$encrypted = encrypt('sensitive data');
$decrypted = decrypt($encrypted);

// With a custom key
$encrypted = encrypt('data', $customHexKey);
$decrypted = decrypt($encrypted, $customHexKey);
```

**How it works:**
- Uses `sodium_crypto_secretbox` (XSalsa20-Poly1305)
- Generates a random nonce for each encryption
- Returns base64-encoded string (nonce prepended to ciphertext)
- Securely zeroes key material from memory after use
- Throws an exception if decryption fails (invalid key or tampered data)

**Parameters:**

| Function | Parameters | Returns |
|----------|-----------|---------|
| `encrypt($message, $key)` | Message string, optional hex key (default: `HEXKEY` constant) | Base64-encoded encrypted string |
| `decrypt($encrypted, $key)` | Encrypted string, optional hex key | Original plaintext string |

## script

Run a CLI script in the background.

```php
script('Queue');          // Runs app/Scripts/Queue.php
script('GenerateApiKey'); // Runs app/Scripts/GenerateApiKey.php
```

**What it does:**
- Finds the PHP CLI binary automatically (handles php-fpm correctly)
- Runs the script fully detached using `nohup`
- Redirects output to `app/logs/Script-{name}-output.txt`
- Returns immediately without waiting for the script to finish

**PHP binary detection order:**
1. `PHP_BINARY` constant (if not php-fpm)
2. `which php` command
3. Common paths: `/usr/bin/php`, `/usr/local/bin/php`, `/opt/homebrew/bin/php`, etc.

## redirect

Redirect to a URL and stop execution.

```php
redirect(BASEURL . '/admin/dashboard');
redirect('/login');
```

Sends a `Location` header and calls `die()`.

## console

Output a value to the browser's JavaScript console.

```php
console('Debug message');
console(['user' => 'john', 'role' => 'admin']);
```

**Parameters:**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `$output` | mixed | — | Value to log (JSON-encoded) |
| `$with_script_tags` | bool | `true` | Wrap in `<script>` tags |

Outputs `<script>console.log(...);</script>` in the HTML. HTML tags inside the JSON are hex-encoded to prevent breaking the page.

## dd

Debug display — dump a variable and stop execution.

```php
dd($variable);
dd(['key' => 'value', 'nested' => ['a', 'b']]);
```

Outputs the value inside `<xmp>` tags (preformatted monospace text) using `print_r()`. Does **not** halt execution despite the name — it just prints.

## plural

Simple English pluralisation helper.

```php
echo $count . ' item' . plural($count);
// 1 item
// 3 items
```

Returns `'s'` if the number is not 1, empty string otherwise.

## str_replace_first

Replace only the first occurrence of a string.

```php
$result = str_replace_first('foo', 'bar', 'foo foo foo');
// 'bar foo foo'
```

**Parameters:**

| Parameter | Type | Description |
|-----------|------|-------------|
| `$from` | string | String to find |
| `$to` | string | Replacement string |
| `$content` | string | Source string |

## Adding Custom Helpers

Create a new PHP file in `app/Helpers/`. It will be auto-loaded on every request.

```php
<?php
// app/Helpers/format_currency.php

function format_currency($amount, $currency = 'GBP') {
    $symbols = ['GBP' => '£', 'USD' => '$', 'EUR' => '€'];
    $symbol = $symbols[$currency] ?? $currency . ' ';
    return $symbol . number_format($amount, 2);
}
```

Now available everywhere:

```php
echo format_currency(29.99);       // £29.99
echo format_currency(100, 'USD');  // $100.00
```
