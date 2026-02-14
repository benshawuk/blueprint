# Configuration

Blueprint uses PHP constants for configuration, split across several files in `app/Config/`.

## Config Files

| File | Purpose |
|------|---------|
| `core.php` | Framework constants shared across all environments (auto-loaded) |
| `template.php` | Template to copy for each environment |
| `dev.php` | Development environment config |
| `stg.php` | Staging environment config |
| `prod.php` | Production environment config |
| `test.php` | Test environment config (used by PHPUnit) |
| `front.php` | Frontend library CDN URLs |
| `routes.php` | Routing overrides and static routes |

## Environment Detection

Blueprint auto-detects the current environment:

1. If `ENV_NAME` is already defined (manual override), use that
2. If the OS is macOS, use `dev`
3. If the domain's subdomain ends with `-stg`, use `stg`
4. Otherwise, use `prod`

The detected environment determines which config file is loaded (e.g. `dev.php` for development).

## Setting Up an Environment

Copy `template.php` to the appropriate filename:

```bash
cp app/Config/template.php app/Config/dev.php   # Development
cp app/Config/template.php app/Config/stg.php   # Staging
cp app/Config/template.php app/Config/prod.php  # Production
```

Then fill in the values for your environment.

## Configuration Reference

### Site Settings

| Constant | Description | Example |
|----------|-------------|---------|
| `ENV_NAME` | Environment name | `'dev'`, `'stg'`, `'prod'` |
| `SITENAME` | Public site name (shown in browser title, etc.) | `'Blueprint'` |
| `ADMIN_SITENAME` | Admin panel site name | `'Blueprint Admin'` |
| `URL_HARDCODED_DOMAIN` | Fallback domain for CLI scripts (no HTTP_HOST available) | `'blueprint.local'` |
| `ADMIN_DOMAIN` | Admin subdomain | `'admin.blueprint.local'` |
| `ADMIN_PORT` | Admin port number | `''` (empty for default) |

### Database

| Constant | Description | Example |
|----------|-------------|---------|
| `DB_HOST` | MySQL host | `'localhost'` |
| `DB_USER` | MySQL username | `'root'` |
| `DB_PASS` | MySQL password | `'password'` |
| `DB_NAME` | Database name | `'blueprint'` |

### Admin Authentication

| Constant | Description | Example |
|----------|-------------|---------|
| `FIXED_ADMIN_USER` | Admin username | `'admin'` |
| `FIXED_ADMIN_PASS` | Bcrypt password hash | `password_hash('pass', PASSWORD_DEFAULT)` |

Generate a password hash:

```bash
php -r "echo password_hash('your-password', PASSWORD_DEFAULT) . PHP_EOL;"
```

### Encryption

| Constant | Description | Example |
|----------|-------------|---------|
| `HEXKEY` | Libsodium encryption key (64 hex chars = 32 bytes) | `bin2hex(random_bytes(32))` |

### Email (SMTP)

| Constant | Description | Example |
|----------|-------------|---------|
| `ALERTS_EMAIL` | Error alert recipient | `'admin@example.com'` |
| `TEAM_ALERTS_EMAIL` | Team alert recipient | `'team@example.com'` |
| `SMTP_HOST` | SMTP server | `'smtp.gmail.com'` |
| `SMTP_USER` | SMTP username | `'user@gmail.com'` |
| `SMTP_PASS` | SMTP password / app password | `'xxxx xxxx xxxx xxxx'` |
| `SMTP_FROM` | From email address | `'noreply@example.com'` |
| `SMTP_NOREPLY` | No-reply address | `'noreply@example.com'` |
| `SMTP_PORT` | SMTP port (587 for TLS) | `587` |
| `SMTP_SENDER` | Sender display name | `'Blueprint'` |
| `SMTP_LOG` | SMTP error log filename | `'smtp-errors.txt'` |

### SMS

| Constant | Description | Example |
|----------|-------------|---------|
| `SMS_API_URL` | SMS provider API endpoint | `'https://api.textmarketer.co.uk/...'` |
| `SMS_FROM` | Sender ID / name | `'Blueprint'` |
| `SMS_USER` | API username | `'user'` |
| `SMS_PASS` | API password | `'pass'` |

### Trusted Proxies

| Constant | Description | Example |
|----------|-------------|---------|
| `TRUSTED_PROXIES` | Proxy IPs/CIDRs for X-Forwarded-For (comma-separated) | `'10.0.0.0/8,172.16.0.0/12'` |

Localhost (`127.0.0.1`, `::1`) is always trusted. Only set this if your app is behind a load balancer or reverse proxy and you need the real client IP for API rate limiting and IP whitelisting.

### Frontend

| Constant | Description | Example |
|----------|-------------|---------|
| `HTMX_BOOST` | Enable HTMX SPA-style navigation | `true` / `false` |
| `FORCE_HTTPS` | Force secure cookies (for behind load balancers) | `true` / `false` |
| `IFRAME_ALLOWED_DOMAINS` | Cross-site iframe embedding | `''`, `'*'`, `'example.com,other.com'` |

### Iframe Embedding Behaviour

| Value | Behaviour |
|-------|-----------|
| `''` (empty) | Same-origin only (`X-Frame-Options: SAMEORIGIN`) |
| `'*'` | Allow embedding from any domain |
| `'example.com,other.com'` | Allow only the listed domains |

## Core Constants (Automatic)

These are set automatically in `core.php` — you don't configure them:

| Constant | Description |
|----------|-------------|
| `APPROOT` | Absolute path to `app/` directory |
| `BASEROOT` | Absolute path to project root |
| `LOGPATH` | Absolute path to `app/logs/` |
| `FW_VERS` | Framework version (e.g. `'2.0.0'`) |
| `URL_PROTOCOL` | `'https://'` or `'http://'` |
| `URL_DOMAIN` | Current domain from Host header |
| `BASEURL` | Full base URL (protocol + domain) |
| `FULLURL` | Full current URL with path and query string |

## Frontend Library URLs

Defined in `app/Config/front.php`:

| Constant | Description |
|----------|-------------|
| `TAILWIND_CSS` | Tailwind CSS CDN URL |
| `HTMX` | HTMX library URL |
| `FONTS` | Google Fonts URL |
| `ADMIN_CSS` | Admin CSS (DataTables + Bootstrap) |
| `ADMIN_JS` | Admin JS (jQuery + DataTables) |

These are used in view header files to load frontend assets.
