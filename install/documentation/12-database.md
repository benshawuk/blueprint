# Database

## Setup

Create a MySQL database and import the schema:

```bash
mysql -u root -p -e "CREATE DATABASE blueprint CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p blueprint < install/blueprint_structure.sql
```

Configure credentials in your environment config:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'password');
define('DB_NAME', 'blueprint');
```

## Schema

The default schema includes these tables:

### `settings`

Key-value store for application settings.

```sql
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting VARCHAR(100) UNIQUE,
    value TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

Default rows: `maintenance_mode`, `site_version`.

### `_users`

User accounts.

```sql
CREATE TABLE _users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE,
    password_hash VARCHAR(255),
    email VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### `api_keys`

API authentication keys.

```sql
CREATE TABLE api_keys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_name VARCHAR(100),
    key_name VARCHAR(100),
    api_key VARCHAR(64) UNIQUE,           -- Stores SHA-256 hash, not the raw key
    enabled TINYINT(1) DEFAULT 1,
    ip_whitelist TEXT,                      -- Comma-separated IPs or '*'
    rate_limit INT DEFAULT 1000,           -- Requests per hour (0/NULL = unlimited)
    permissions LONGTEXT,                  -- JSON (reserved for future use)
    expires_at DATETIME,                   -- NULL = never expires
    last_used_at DATETIME,
    usage_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### `rate_limit_log`

Tracks API requests for rate limiting.

```sql
CREATE TABLE rate_limit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    api_key_id INT,
    endpoint VARCHAR(255),
    ip_address VARCHAR(45),
    timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ratelimit (api_key_id, timestamp)
);
```

### `_emails`

Email queue. See [Email, SMS & Queues](09-email-sms-queues.md) for column details.

### `_sms`

SMS queue. See [Email, SMS & Queues](09-email-sms-queues.md) for column details.

### `_jobs`

Generic job queue. See [Email, SMS & Queues](09-email-sms-queues.md) for column details.

### `items`

Demo table for the example CRUD model.

```sql
CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255),
    description TEXT,
    status ENUM('active','inactive','draft') DEFAULT 'draft',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

## Querying the Database

All database access goes through models that extend `App\Core\Model`. See the [Models](05-models.md) doc for the full query API.

Quick reference:

```php
// Prepare and bind
$this->query('SELECT * FROM users WHERE id = :id');
$this->bind(':id', $userId);

// Fetch results
$user = $this->fetch();          // Single row (stdClass)
$users = $this->fetchAll();      // All rows (array of stdClass)
$count = $this->fetchString();   // Single value as string

// Write operations
$this->query('INSERT INTO users (name) VALUES (:name)');
$this->bind(':name', 'John');
$this->execute();
$newId = $this->lastInsertId();
```

## Transactions

```php
$this->beginTransaction();
try {
    // Multiple queries...
    $this->commit();
} catch (\Exception $e) {
    $this->rollback();
    throw $e;
}
```

## Connection Details

- **Driver:** MySQL via PDO
- **Charset:** utf8mb4 (full Unicode support including emoji)
- **Error mode:** Exceptions (`PDO::ERRMODE_EXCEPTION`)
- **Persistent connections:** Enabled
- **Prepared statements:** All queries use parameterised prepared statements (SQL injection safe)
