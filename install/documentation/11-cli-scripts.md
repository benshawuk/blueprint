# CLI Scripts

CLI scripts handle background tasks, maintenance operations, and setup. They live in `app/Scripts/`.

## Running Scripts

Scripts are run from the command line:

```bash
php app/Scripts/ScriptName.php
php app/Scripts/ScriptName.php arg1 arg2
```

Or triggered from web requests using the `script()` helper:

```php
script('Queue');  // Runs app/Scripts/Queue.php in the background
```

## Queue Worker

**File:** `app/Scripts/Queue.php`

Processes the email, SMS, and job queues.

```bash
php app/Scripts/Queue.php
```

**What it does:**
1. Acquires an exclusive lock (prevents concurrent runs)
2. Resets stale processing records (stuck > 5 minutes)
3. Processes up to 50 pending emails
4. Processes up to 50 pending SMS messages
5. Processes up to 50 pending jobs

**Cron setup for continuous processing:**

```bash
* * * * * php /path/to/blueprint/app/Scripts/Queue.php
```

See the [Email, SMS & Queues](09-email-sms-queues.md) doc for full queue details.

## Generate API Key

**File:** `app/Scripts/GenerateApiKey.php`

Generates API keys for the authentication system.

```bash
# Display a key (not stored in database)
php app/Scripts/GenerateApiKey.php

# Generate and store in database
php app/Scripts/GenerateApiKey.php "Client Name" "Key Name"
```

When stored, the key is:
- Hashed with SHA-256 before storage
- Set to enabled with a default rate limit of 1000 requests/hour
- Displayed once — save it immediately, it cannot be retrieved later

## Database Seeder

**File:** `app/Scripts/Seed.php`

Populates the database with default data.

```bash
# Seed all tables
php app/Scripts/Seed.php

# Seed specific table
php app/Scripts/Seed.php settings
php app/Scripts/Seed.php items
```

**Default data seeded:**

| Table | Data |
|-------|------|
| `settings` | `maintenance_mode = 0`, `site_version = {FW_VERS}` |
| `items` | 3 sample items (active, inactive, draft) |

Uses `INSERT ... ON DUPLICATE KEY UPDATE` so it's safe to run multiple times.

## Script Lock

The `ScriptLock` class (`app/Core/ScriptLock.php`) prevents concurrent execution of CLI scripts.

```php
use App\Core\ScriptLock;

// At the top of your script:
new ScriptLock('my-script', 'MyScript.php');

// Script logic here — only one instance runs at a time
```

**How it works:**
- Creates a lock file in `app/cache/` (e.g. `my-script_lock.pid`)
- Uses `flock()` for atomic file locking
- Stores the PID in the lock file
- Automatically removes the lock on shutdown
- Detects stale locks older than 5 minutes (configurable) and removes them

**Parameters:**

| Parameter | Type | Default | Description |
|-----------|------|---------|-------------|
| `$lockIdentifier` | string | — | Unique name for the lock file |
| `$scriptName` | string | — | Display name for log messages |
| `$maxLockAge` | int | `300` | Seconds before a lock is considered stale |

## Writing Custom Scripts

Create a new PHP file in `app/Scripts/`:

```php
<?php
// app/Scripts/CleanupLogs.php

require_once __DIR__ . '/../bootstrap.php';

use App\Core\ScriptLock;

// Prevent concurrent runs
new ScriptLock('cleanup-logs', 'CleanupLogs.php');

echo "Starting log cleanup...\n";

$logDir = LOGPATH;
$files = glob($logDir . '*.txt');
$cutoff = strtotime('-30 days');

foreach ($files as $file) {
    if (filemtime($file) < $cutoff) {
        unlink($file);
        echo "Deleted: " . basename($file) . "\n";
    }
}

echo "Done.\n";
```

Run it:

```bash
php app/Scripts/CleanupLogs.php
```

Or trigger it from a web request:

```php
script('CleanupLogs');
```
