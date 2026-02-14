<?php

/*
 * Example Model
 * Demo model for the items table - used as a reference implementation
 */

namespace App\Models;

use App\Core\Model;

class Example extends Model {

    /**
     * Get all items
     */
    public function getAll() {

        $this->query("SELECT * FROM items");
        return $this->fetchAll();
    }

    /**
     * Get a single item by ID
     */
    public function getById($id) {

        $this->query("SELECT * FROM items WHERE id = :id");
        $this->bind(':id', $id);
        return $this->fetch();
    }

    /**
     * Create a new item
     */
    public function create($data) {

        $this->query("INSERT INTO items (title, description, status)
                       VALUES (:title, :description, :status)");
        $this->bind(':title', $data['title']);
        $this->bind(':description', $data['description']);
        $this->bind(':status', $data['status']);
        $this->execute();

        return $this->lastInsertId();
    }

    /**
     * Update an existing item
     */
    public function update($id, $data) {

        $this->query("UPDATE items SET title = :title, description = :description, status = :status
                       WHERE id = :id");
        $this->bind(':id', $id);
        $this->bind(':title', $data['title']);
        $this->bind(':description', $data['description']);
        $this->bind(':status', $data['status']);
        $this->execute();
    }

    /**
     * Delete an item
     */
    public function delete($id) {

        $this->query("DELETE FROM items WHERE id = :id");
        $this->bind(':id', $id);
        $this->execute();
    }

}
