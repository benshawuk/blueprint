<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Example;

/**
 * Model Unit Tests
 * Tests the Example model and core database functionality
 */
class ModelTest extends TestCase
{
    private $testItemId;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a test item for use in tests
        $this->testItemId = $this->createTestItem([
            'title' => 'Model Test Item',
            'description' => 'Created by ModelTest',
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        // Clean up test items
        if ($this->testItemId) {
            $this->db->query("DELETE FROM items WHERE id = :id");
            $this->db->bind(':id', $this->testItemId);
            $this->db->execute();
        }

        // Clean up any other test items created during tests
        $this->db->query("DELETE FROM items WHERE title LIKE 'ModelTest%' OR title LIKE 'Model Test%' OR title LIKE 'Test Create%'");
        $this->db->execute();

        parent::tearDown();
    }

    /**
     * Test database connection
     */
    public function testDatabaseConnection(): void
    {
        $this->db->query("SELECT 1 as test");
        $result = $this->db->fetch();

        $this->assertNotNull($result);
        $this->assertEquals(1, $result->test);
    }

    /**
     * Test Example model getAll()
     */
    public function testGetAll(): void
    {
        $exampleModel = new Example();
        $items = $exampleModel->getAll();

        $this->assertIsArray($items);
        $this->assertGreaterThanOrEqual(1, count($items), 'Should return at least 1 item');
    }

    /**
     * Test Example model getById()
     */
    public function testGetById(): void
    {
        $exampleModel = new Example();
        $item = $exampleModel->getById($this->testItemId);

        $this->assertNotNull($item);
        $this->assertEquals($this->testItemId, $item->id);
        $this->assertEquals('Model Test Item', $item->title);
        $this->assertEquals('Created by ModelTest', $item->description);
        $this->assertEquals('active', $item->status);
    }

    /**
     * Test Example model create()
     */
    public function testCreate(): void
    {
        $exampleModel = new Example();

        $newId = $exampleModel->create([
            'title' => 'Test Create Item',
            'description' => 'Created via model create()',
            'status' => 'draft',
        ]);

        $this->assertNotNull($newId);
        $this->assertGreaterThan(0, $newId);

        // Verify it was created
        $item = $exampleModel->getById($newId);
        $this->assertNotNull($item);
        $this->assertEquals('Test Create Item', $item->title);
        $this->assertEquals('draft', $item->status);

        // Clean up
        $exampleModel->delete($newId);
    }

    /**
     * Test Example model update()
     */
    public function testUpdate(): void
    {
        $exampleModel = new Example();

        $exampleModel->update($this->testItemId, [
            'title' => 'ModelTest Updated Item',
            'description' => 'Updated description',
            'status' => 'inactive',
        ]);

        $item = $exampleModel->getById($this->testItemId);
        $this->assertNotNull($item);
        $this->assertEquals('ModelTest Updated Item', $item->title);
        $this->assertEquals('Updated description', $item->description);
        $this->assertEquals('inactive', $item->status);
    }

    /**
     * Test Example model delete()
     */
    public function testDelete(): void
    {
        $exampleModel = new Example();

        // Create an item to delete
        $deleteId = $exampleModel->create([
            'title' => 'ModelTest Delete Me',
            'description' => 'This item will be deleted',
            'status' => 'draft',
        ]);

        // Verify it exists
        $item = $exampleModel->getById($deleteId);
        $this->assertNotNull($item);

        // Delete it
        $exampleModel->delete($deleteId);

        // Verify it's gone
        $item = $exampleModel->getById($deleteId);
        $this->assertFalse($item);
    }

    /**
     * Test data encryption/decryption if HEXKEY is set
     */
    public function testDataEncryption(): void
    {
        if (!defined('HEXKEY') || HEXKEY === '') {
            $this->markTestSkipped('HEXKEY not set - skipping encryption tests');
        }

        $originalValue = 'test@example.com';

        // Test encryption
        $encrypted = encrypt($originalValue);
        $this->assertNotEquals($originalValue, $encrypted);

        // Test decryption
        $decrypted = decrypt($encrypted);
        $this->assertEquals($originalValue, $decrypted);
    }

    /**
     * Test model inheritance
     */
    public function testModelInheritance(): void
    {
        $exampleModel = new Example();

        // Test that model extends App\Core\Model
        $this->assertInstanceOf('App\Core\Model', $exampleModel);
    }

    /**
     * Test connection failure throws RuntimeException
     */
    public function testConnectionFailureThrowsRuntimeException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Database connection failed');

        // Create a Model instance (connects with valid credentials via parent::setUp)
        $model = new \App\Core\Model();

        // Use reflection to set invalid credentials
        $ref = new \ReflectionClass($model);

        $ref->getProperty('host')->setValue($model, 'invalid_host_that_does_not_exist');
        $ref->getProperty('user')->setValue($model, 'invalid_user');
        $ref->getProperty('pass')->setValue($model, 'invalid_pass');
        $ref->getProperty('dbname')->setValue($model, 'invalid_db');

        // Attempt to reconnect with bad credentials - should throw RuntimeException
        $model->createPdoInstance();
    }

    /**
     * Test database query methods
     */
    public function testDatabaseQueryMethods(): void
    {
        // Test fetchAll
        $this->db->query("SELECT * FROM items WHERE id = :id");
        $this->db->bind(':id', $this->testItemId);
        $items = $this->db->fetchAll();

        $this->assertCount(1, $items);
        $this->assertEquals($this->testItemId, $items[0]->id);

        // Test fetch
        $this->db->query("SELECT * FROM items WHERE id = :id");
        $this->db->bind(':id', $this->testItemId);
        $item = $this->db->fetch();

        $this->assertNotNull($item);
        $this->assertEquals($this->testItemId, $item->id);

        // Test fetchString
        $this->db->query("SELECT title FROM items WHERE id = :id");
        $this->db->bind(':id', $this->testItemId);
        $title = $this->db->fetchString();

        $this->assertEquals('Model Test Item', $title);

        // Test rowCount
        $this->db->query("SELECT * FROM items WHERE id = :id");
        $this->db->bind(':id', $this->testItemId);
        $this->db->execute();
        $rowCount = $this->db->rowCount();

        $this->assertEquals(1, $rowCount);
    }
}
