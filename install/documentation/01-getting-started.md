# Getting Started

## Requirements

- PHP 8.4+ with extensions: PDO, MySQL, libsodium, mbstring, curl
- MySQL or MariaDB 8.0+
- Composer
- A web server: Caddy (recommended), Nginx, or Apache

## Installation

### 1. Clone the project

```bash
git clone https://github.com/benshawuk/blueprint.git blueprint
cd blueprint
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Create the database

Create a MySQL database, then import the schema:

```bash
mysql -u root -p -e "CREATE DATABASE blueprint CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p blueprint < install/blueprint_structure.sql
```

### 4. Configure your environment

Copy the config template for your environment:

```bash
# For development
cp app/Config/template.php app/Config/dev.php
```

Edit `app/Config/dev.php` and fill in your values. At minimum you need:

- Database credentials (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`)
- Admin credentials (`FIXED_ADMIN_USER`, `FIXED_ADMIN_PASS`)
- Encryption key (`HEXKEY`)

See the [Configuration](03-configuration.md) doc for all options.

### 5. Generate an encryption key

Generate a 64-character hex key for libsodium encryption:

```bash
php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
```

Paste the output as the `HEXKEY` value in your config.

### 6. Set up writable directories

The framework needs write access to these directories:

```bash
chmod -R 775 app/logs
chmod -R 775 app/cache
```

### 7. Configure your web server

Point your document root to the `public/` directory. All requests must route through `public/index.php`.

**Caddy** (recommended) - edit the included `Caddyfile`:

```
blueprint.local {
    root * /path/to/blueprint/public
    encode gzip
    php_fastcgi 127.0.0.1:9000
    file_server
    try_files {path} {path}/ /index.php?{query}
}
```

**Nginx**:

```nginx
server {
    listen 80;
    server_name blueprint.local;
    root /path/to/blueprint/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass 127.0.0.1:9000;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }
}
```

**Apache** - add an `.htaccess` file in `public/`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php?$1 [L,QSA]
```

### 8. Seed the database (optional)

Populate default settings and demo data:

```bash
php app/Scripts/Seed.php
```

Or seed specific tables:

```bash
php app/Scripts/Seed.php settings
php app/Scripts/Seed.php items
```

### 9. Visit your site

Open your configured domain (e.g. `http://blueprint.local`) in a browser. You should see the homepage.

Admin panel: `http://blueprint.local/admin`

## Project Structure

```
blueprint/
├── public/              Document root (index.php entry point, CSS, JS, assets)
├── app/
│   ├── bootstrap.php    Application initialisation
│   ├── Config/          Environment and framework configuration
│   ├── Core/            Framework core classes
│   ├── Classes/         Application-level classes
│   ├── Controllers/     Request handlers
│   ├── Models/          Database models
│   ├── Views/           PHP templates
│   ├── Middleware/       Request middleware
│   ├── Helpers/         Global helper functions
│   ├── Scripts/         CLI scripts and background workers
│   ├── logs/            Log files (runtime)
│   └── cache/           File cache (runtime)
├── install/
│   ├── blueprint_structure.sql   Database schema
│   └── documentation/            This documentation
├── tests/               PHPUnit tests
├── Caddyfile            Caddy web server config
├── composer.json        PHP dependencies
└── phpunit.xml          Test configuration
```

## How a Request Works

1. Web server routes all requests to `public/index.php`
2. `index.php` loads `app/bootstrap.php`
3. Bootstrap loads config, helpers, detects environment, and sets up error handling
4. The `Router` parses the URL and dispatches to the correct controller method
5. The controller loads models, processes data, and renders a view (or returns JSON for APIs)
