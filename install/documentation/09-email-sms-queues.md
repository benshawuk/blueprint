# Email, SMS & Queues

Blueprint includes a database-backed queue system for sending emails, SMS messages, and processing background jobs.

## Email

The `Email` class (`app/Core/Email.php`) sends emails via SMTP using PHPMailer.

### Sending Emails

```php
use App\Core\Email;

$email = new Email();

// Queue and process in background (recommended)
$email->send('user@example.com', 'Welcome', '<h1>Hello!</h1>');

// Queue only (processed next time the worker runs)
$email->sendQ('user@example.com', 'Welcome', '<h1>Hello!</h1>');

// Send immediately (blocks until sent)
$result = $email->sendNow('user@example.com', 'Welcome', '<h1>Hello!</h1>');
// Returns 'success' or an error message
```

### Attachments

Pass the file path and filename as additional parameters:

```php
$email->send(
    'user@example.com',
    'Your Invoice',
    '<p>Please find your invoice attached.</p>',
    '/path/to/invoice.pdf',
    'invoice.pdf'
);
```

### SMTP Configuration

Set these in your environment config (e.g. `dev.php`):

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
define('SMTP_PORT', 587);
define('SMTP_FROM', 'noreply@example.com');
define('SMTP_NOREPLY', 'noreply@example.com');
define('SMTP_SENDER', 'My App');
define('SMTP_LOG', 'smtp-errors.txt');
```

## SMS

The `Sms` class (`app/Core/Sms.php`) sends SMS messages via an HTTP API.

### Sending SMS

```php
use App\Core\Sms;

$sms = new Sms();

// Queue and process in background (recommended)
$sms->send('07700900000', 'Your verification code is 1234');

// Queue only
$sms->sendQ('07700900000', 'Your verification code is 1234');

// Send immediately
$sms->sendNow('07700900000', 'Your verification code is 1234');
```

### SMS Configuration

```php
define('SMS_API_URL', 'https://api.textmarketer.co.uk/...');
define('SMS_FROM', 'MyApp');
define('SMS_USER', 'api-username');
define('SMS_PASS', 'api-password');
```

The default provider is TextMarketer (XML API). To use a different provider, update the `providerApi()` method in `Sms.php`.

## Job Queue

For generic background processing beyond email and SMS.

### Adding Jobs

```php
$queue = new \App\Models\Queue();

// Add a job with a type and JSON payload
$queue->addJob('send_notification', json_encode([
    'user_id' => 42,
    'message' => 'Your order has shipped'
]));

// Custom max attempts (default is 3)
$queue->addJob('generate_report', json_encode([
    'report_type' => 'monthly',
    'month' => '2024-01'
]), 5);
```

### Processing Jobs

Jobs are processed by the queue worker script. Add your job types to the switch statement in `app/Scripts/Queue.php`:

```php
case 'send_notification':
    $user = $this->model('User')->getUserById($payload['user_id']);
    // Send notification logic...
    break;

case 'generate_report':
    // Generate report logic...
    break;
```

## Queue Worker

The queue worker processes all three queue types (email, SMS, jobs) in a single run.

### Running the Worker

```bash
php app/Scripts/Queue.php
```

### Setting Up a Cron Job

For continuous queue processing, add a cron entry:

```bash
# Run every minute
* * * * * php /path/to/blueprint/app/Scripts/Queue.php
```

### How It Works

1. The worker acquires a lock (prevents multiple instances running simultaneously)
2. Resets any stale "processing" records (stuck for more than 5 minutes)
3. Processes up to 50 emails per batch
4. Processes up to 50 SMS messages per batch
5. Processes up to 50 jobs per batch
6. Releases the lock

### Retry Logic

Failed items are retried automatically:

| Queue | Max Attempts | Behaviour on Failure |
|-------|-------------|---------------------|
| Email | 4 | Error logged, attempts incremented |
| SMS | 4 | Error logged, attempts incremented |
| Jobs | Configurable (default 3) | Status reset to `pending`, attempts incremented |

After reaching max attempts, items are left in the queue but no longer picked up for processing.

### Stale Processing Recovery

If the worker crashes mid-processing, items marked as `processing` for more than 5 minutes are automatically reset on the next run. This prevents items from getting permanently stuck.

## Queue Database Tables

### `_emails`

| Column | Type | Description |
|--------|------|-------------|
| `email_to` | VARCHAR(255) | Recipient email |
| `subject` | VARCHAR(255) | Email subject |
| `body` | LONGTEXT | HTML email body |
| `attachment` | LONGTEXT | File data |
| `attachment_filename` | VARCHAR(255) | Original filename |
| `success` | TINYINT(1) | `0` = pending, `1` = sent |
| `send_attempts` | INT | Number of send attempts |
| `processing` | TINYINT(1) | `1` = currently being processed |
| `last_error` | TEXT | Last error message |

### `_sms`

| Column | Type | Description |
|--------|------|-------------|
| `sms_to` | VARCHAR(20) | Recipient phone number |
| `body` | TEXT | Message text |
| `success` | TINYINT(1) | `0` = pending, `1` = sent |
| `send_attempts` | INT | Number of send attempts |
| `processing` | TINYINT(1) | `1` = currently being processed |
| `message_id` | VARCHAR(100) | Provider message ID |
| `last_error` | TEXT | Last error message |

### `_jobs`

| Column | Type | Description |
|--------|------|-------------|
| `type` | VARCHAR(100) | Job type identifier |
| `payload` | LONGTEXT | JSON data |
| `status` | ENUM | `pending`, `processing`, `completed`, `failed` |
| `attempts` | INT | Number of attempts made |
| `max_attempts` | INT | Maximum retry attempts |
| `error` | TEXT | Last error message |
| `started_at` | DATETIME | When processing started |
| `completed_at` | DATETIME | When completed successfully |
