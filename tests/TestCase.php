<?php

namespace Tests;

use PHPUnit\Framework\TestCase as PHPUnitTestCase;
use App\Core\Model;

/**
 * Base Test Case
 * Provides common functionality for all tests
 *
 * @property Model $db Database connection
 *
 * PHPUnit Methods:
 * @method void setUp() Set up test environment
 * @method void tearDown() Clean up test environment
 * @method void assertEquals($expected, $actual, $message = '') Assert equality
 * @method void assertNotEquals($expected, $actual, $message = '') Assert inequality
 * @method void assertTrue($condition, $message = '') Assert true
 * @method void assertFalse($condition, $message = '') Assert false
 * @method void assertNotNull($value, $message = '') Assert not null
 * @method void assertNull($value, $message = '') Assert null
 * @method void assertCount($expectedCount, $haystack, $message = '') Assert count
 * @method void assertEmpty($actual, $message = '') Assert empty
 * @method void assertNotEmpty($actual, $message = '') Assert not empty
 *
 * Test Data Creation Methods:
 * @method int createTestItem(array $data = []) Create test item in items table
 *
 * Session Methods:
 * @method void setAdminSession() Set admin session
 *
 * Database Assertion Methods:
 * @method void assertDatabaseHas(string $table, array $data) Assert database has record
 * @method void assertDatabaseMissing(string $table, array $data) Assert database missing record
 */
abstract class TestCase extends PHPUnitTestCase
{
    /** @var Model Database connection */
    protected $db;

    /** @var array Test data storage */
    protected $testData = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Initialize database connection
        $this->db = new Model();

        // Clear any existing session data
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        // Clear session
        $_SESSION = [];

        parent::tearDown();
    }

    /**
     * Create a test item in the items table
     */
    protected function createTestItem($data = []): int
    {
        $defaultData = [
            'title' => 'Test Item',
            'description' => 'Test description',
            'status' => 'active',
        ];

        $data = array_merge($defaultData, $data);

        $this->db->query("INSERT INTO items (title, description, status)
                           VALUES (:title, :description, :status)");
        $this->db->bind(':title', $data['title']);
        $this->db->bind(':description', $data['description']);
        $this->db->bind(':status', $data['status']);

        $result = $this->db->execute();
        if (!$result) {
            throw new \Exception("Failed to create test item.\nData: " . json_encode($data, JSON_PRETTY_PRINT));
        }
        return $this->db->lastInsertId();
    }

    /**
     * Simulate an admin session
     */
    protected function setAdminSession(): void
    {
        $_SESSION['adminIsLoggedIn'] = true;
    }

    /**
     * Assert that a database record exists
     */
    protected function assertDatabaseHas(string $table, array $data): void
    {
        $where = [];
        $values = [];

        foreach ($data as $key => $value) {
            $where[] = "`{$key}` = :{$key}";
            $values[$key] = $value;
        }

        $sql = "SELECT COUNT(*) as count FROM `{$table}` WHERE " . implode(' AND ', $where);

        $this->db->query($sql);
        foreach ($values as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }

        $result = $this->db->fetch();
        $this->assertGreaterThan(0, $result->count, "Record not found in table {$table}");
    }

    /**
     * Assert that a database record does not exist
     */
    protected function assertDatabaseMissing(string $table, array $data): void
    {
        $where = [];
        $values = [];

        foreach ($data as $key => $value) {
            $where[] = "`{$key}` = :{$key}";
            $values[$key] = $value;
        }

        $sql = "SELECT COUNT(*) as count FROM `{$table}` WHERE " . implode(' AND ', $where);

        $this->db->query($sql);
        foreach ($values as $key => $value) {
            $this->db->bind(':' . $key, $value);
        }

        $result = $this->db->fetch();
        $this->assertEquals(0, $result->count, "Record found in table {$table} when it should not exist");
    }
}
