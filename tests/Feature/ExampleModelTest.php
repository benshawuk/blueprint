<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Example;

/**
 * Example Model Feature Tests
 * Integration tests for the Example model CRUD operations
 */
class ExampleModelTest extends TestCase
{
    private $exampleModel;
    private $createdItemIds = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->exampleModel = new Example();
    }

    protected function tearDown(): void
    {
        // Clean up all items created during tests
        foreach ($this->createdItemIds as $id) {
            $this->db->query("DELETE FROM items WHERE id = :id");
            $this->db->bind(':id', $id);
            $this->db->execute();
        }

        parent::tearDown();
    }

    /**
     * Track created item IDs for cleanup
     */
    private function trackItem(int $id): int
    {
        $this->createdItemIds[] = $id;
        return $id;
    }

    /**
     * Test creating an item
     */
    public function testCreateItem(): void
    {
        $id = $this->trackItem($this->exampleModel->create([
            'title' => 'Feature Test Item',
            'description' => 'Created by ExampleModelTest',
            'status' => 'active',
        ]));

        $this->assertGreaterThan(0, $id);
        $this->assertDatabaseHas('items', [
            'id' => $id,
            'title' => 'Feature Test Item',
            'status' => 'active',
        ]);
    }

    /**
     * Test reading an item by ID
     */
    public function testReadItemById(): void
    {
        $id = $this->trackItem($this->exampleModel->create([
            'title' => 'Read Test Item',
            'description' => 'This item will be read by ID',
            'status' => 'draft',
        ]));

        $item = $this->exampleModel->getById($id);

        $this->assertNotNull($item);
        $this->assertEquals($id, $item->id);
        $this->assertEquals('Read Test Item', $item->title);
        $this->assertEquals('This item will be read by ID', $item->description);
        $this->assertEquals('draft', $item->status);
    }

    /**
     * Test updating an item
     */
    public function testUpdateItem(): void
    {
        $id = $this->trackItem($this->exampleModel->create([
            'title' => 'Update Test Item',
            'description' => 'Original description',
            'status' => 'draft',
        ]));

        $this->exampleModel->update($id, [
            'title' => 'Updated Title',
            'description' => 'Updated description',
            'status' => 'active',
        ]);

        $item = $this->exampleModel->getById($id);
        $this->assertEquals('Updated Title', $item->title);
        $this->assertEquals('Updated description', $item->description);
        $this->assertEquals('active', $item->status);
    }

    /**
     * Test deleting an item
     */
    public function testDeleteItem(): void
    {
        $id = $this->exampleModel->create([
            'title' => 'Delete Test Item',
            'description' => 'This item will be deleted',
            'status' => 'draft',
        ]);

        // Verify it exists
        $this->assertDatabaseHas('items', ['id' => $id]);

        // Delete it
        $this->exampleModel->delete($id);

        // Verify it's gone
        $this->assertDatabaseMissing('items', ['id' => $id]);
    }

    /**
     * Test getAll returns correct count
     */
    public function testGetAllReturnsCorrectCount(): void
    {
        // Get initial count
        $initialItems = $this->exampleModel->getAll();
        $initialCount = count($initialItems);

        // Create 3 items
        $this->trackItem($this->exampleModel->create([
            'title' => 'Count Test Item 1',
            'description' => 'First item',
            'status' => 'active',
        ]));

        $this->trackItem($this->exampleModel->create([
            'title' => 'Count Test Item 2',
            'description' => 'Second item',
            'status' => 'inactive',
        ]));

        $this->trackItem($this->exampleModel->create([
            'title' => 'Count Test Item 3',
            'description' => 'Third item',
            'status' => 'draft',
        ]));

        // Verify count increased by 3
        $allItems = $this->exampleModel->getAll();
        $this->assertCount($initialCount + 3, $allItems, 'getAll should return 3 more items than initial count');
    }
}
