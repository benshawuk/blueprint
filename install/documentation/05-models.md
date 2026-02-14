# Models

Models handle all database interaction. They live in `app/Models/` and extend `App\Core\Model`.

## Creating a Model

```php
<?php
// app/Models/Product.php

namespace App\Models;

use App\Core\Model;

class Product extends Model {

    public function getAll() {
        $this->query('SELECT * FROM products ORDER BY created_at DESC');
        return $this->fetchAll();
    }

    public function getById($id) {
        $this->query('SELECT * FROM products WHERE id = :id');
        $this->bind(':id', $id);
        return $this->fetch();
    }

    public function create($data) {
        $this->query('INSERT INTO products (name, price) VALUES (:name, :price)');
        $this->bind(':name', $data['name']);
        $this->bind(':price', $data['price']);
        $this->execute();
        return $this->lastInsertId();
    }

    public function update($id, $data) {
        $this->query('UPDATE products SET name = :name, price = :price WHERE id = :id');
        $this->bind(':name', $data['name']);
        $this->bind(':price', $data['price']);
        $this->bind(':id', $id);
        return $this->execute();
    }

    public function delete($id) {
        $this->query('DELETE FROM products WHERE id = :id');
        $this->bind(':id', $id);
        return $this->execute();
    }
}
```

## Base Model Methods

### Query Building

#### `query($sql)`

Prepare a SQL statement.

```php
$this->query('SELECT * FROM users WHERE id = :id');
```

#### `bind($param, $value, $type = null)`

Bind a value to a prepared statement parameter. The type is auto-detected if not provided.

```php
$this->bind(':id', $id);           // Auto-detects type
$this->bind(':id', $id, PDO::PARAM_INT);  // Explicit type
```

Auto-detection rules:
- `int` → `PDO::PARAM_INT`
- `bool` → `PDO::PARAM_BOOL`
- `null` → `PDO::PARAM_NULL`
- Everything else → `PDO::PARAM_STR`

#### `execute()`

Execute the prepared statement. Returns `true` on success, `false` on failure.

```php
$this->query('DELETE FROM items WHERE id = :id');
$this->bind(':id', $id);
$success = $this->execute();
```

### Fetching Results

#### `fetch()`

Fetch a single row as a `stdClass` object.

```php
$this->query('SELECT * FROM users WHERE id = :id');
$this->bind(':id', 1);
$user = $this->fetch();
// $user->username, $user->email, etc.
```

#### `fetchAll()`

Fetch all rows as an array of `stdClass` objects.

```php
$this->query('SELECT * FROM users');
$users = $this->fetchAll();
// $users[0]->username, etc.
```

#### `fetchString()`

Fetch a single value as a string. Useful for counts and aggregate queries.

```php
$this->query('SELECT COUNT(*) FROM users');
$count = $this->fetchString();
// '42'
```

#### `fetchArr()`

Fetch all rows as an array of associative arrays (instead of objects).

```php
$this->query('SELECT * FROM users');
$users = $this->fetchArr();
// $users[0]['username']
```

#### `fetchAssoc()`

Fetch a single row as an associative array.

```php
$this->query('SELECT * FROM users WHERE id = :id');
$this->bind(':id', 1);
$user = $this->fetchAssoc();
// $user['username']
```

### Utility Methods

#### `rowCount()`

Get the number of rows affected by the last statement.

```php
$this->query('UPDATE users SET active = 1 WHERE created_at > :date');
$this->bind(':date', '2024-01-01');
$this->execute();
$updated = $this->rowCount();
```

#### `lastInsertId()`

Get the ID of the last inserted row.

```php
$this->query('INSERT INTO users (username) VALUES (:name)');
$this->bind(':name', 'john');
$this->execute();
$newId = $this->lastInsertId();
```

### Transactions

Use transactions to group multiple queries that must all succeed or all fail.

```php
$this->beginTransaction();

try {
    $this->query('INSERT INTO orders (user_id, total) VALUES (:user, :total)');
    $this->bind(':user', $userId);
    $this->bind(':total', $total);
    $this->execute();
    $orderId = $this->lastInsertId();

    $this->query('INSERT INTO order_items (order_id, product_id) VALUES (:order, :product)');
    $this->bind(':order', $orderId);
    $this->bind(':product', $productId);
    $this->execute();

    $this->commit();
} catch (\Exception $e) {
    $this->rollback();
    throw $e;
}
```

## Database Connection

The Model base class connects to MySQL using PDO with:
- **Charset**: utf8mb4
- **Error mode**: Exception (errors throw PDOException)
- **Persistent connections**: Enabled for connection pooling
- **Credentials**: From environment constants (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`)

Connection errors are caught, logged to `general-log.txt`, and re-thrown as a `RuntimeException`.

## Built-in Models

| Model | Table | Purpose |
|-------|-------|---------|
| `Example` | `items` | Demo CRUD model — use as a reference |
| `User` | `_users` | User accounts |
| `Settings` | `settings` | Key-value application settings |
| `Queue` | `_emails`, `_sms`, `_jobs` | Email, SMS, and job queues |
