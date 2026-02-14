# Testing

Blueprint uses PHPUnit for testing.

## Setup

### Test Database

Create a separate database for tests:

```bash
mysql -u root -p -e "CREATE DATABASE blueprint_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p blueprint_test < install/blueprint_structure.sql
```

### Test Configuration

The test environment config is at `app/Config/test.php`. It includes:

- Separate test database credentials
- `TEST_MODE` flag set to `true`
- `DISABLE_EMAIL_SENDING` and `DISABLE_SMS_SENDING` flags
- Test-specific encryption key and admin credentials

## Running Tests

```bash
# Run all tests
composer test

# Or directly with PHPUnit
./vendor/bin/phpunit

# Run a specific test file
./vendor/bin/phpunit tests/Unit/ModelTest.php

# Run a specific test method
./vendor/bin/phpunit --filter testGetById tests/Unit/ModelTest.php
```

## Test Structure

```
tests/
├── bootstrap.php        Test bootstrap (loads test config)
├── Unit/                Unit tests
│   ├── ModelTest.php
│   ├── RouterTest.php
│   ├── RateLimiterTest.php
│   ├── ApiResponseTest.php
│   ├── ApiAuthTest.php
│   ├── ApiClientTest.php
│   ├── AdminSessionTest.php
│   ├── QueueModelTest.php
│   ├── ScriptHelperTest.php
│   └── Stubs/           Test doubles and stubs
└── Feature/             Feature/integration tests
```

## Writing Tests

### Unit Test Example

```php
<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class MyModelTest extends TestCase {

    public function testCreateReturnsId() {
        $model = new \App\Models\Example();
        $id = $model->create([
            'title' => 'Test Item',
            'description' => 'A test',
            'status' => 'draft'
        ]);
        $this->assertNotEmpty($id);
    }

    public function testGetByIdReturnsCorrectItem() {
        $model = new \App\Models\Example();
        $id = $model->create(['title' => 'Find Me', 'description' => '', 'status' => 'active']);

        $item = $model->getById($id);
        $this->assertEquals('Find Me', $item->title);
        $this->assertEquals('active', $item->status);
    }
}
```

### PHPUnit Configuration

The `phpunit.xml` file configures:

- **Bootstrap:** `tests/bootstrap.php`
- **Test suites:** Unit and Feature
- **Source directories for coverage:** `app/` (excludes Config, Views, Scripts, Editor)

## Test Coverage

Generate a coverage report:

```bash
./vendor/bin/phpunit --coverage-html coverage/
```

Open `coverage/index.html` in a browser to view the report. Requires Xdebug or PCOV.
