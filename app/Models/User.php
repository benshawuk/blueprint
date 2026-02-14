<?php

/*
 * User Model
 * Manages user accounts in the database
 */

namespace App\Models;

use App\Core\Model;

class User extends Model {

    /**
     * Get user by ID
     */
    public function getUserById($id) {

        $this->query("SELECT * FROM _users WHERE id = :id");
        $this->bind(':id', $id);
        return $this->fetch();
    }

    /**
     * Get user by username
     */
    public function getUserByUsername($username) {

        $this->query("SELECT * FROM _users WHERE username = :username");
        $this->bind(':username', $username);
        return $this->fetch();
    }

    /**
     * Get all users
     */
    public function getAllUsers() {

        $this->query("SELECT * FROM _users");
        return $this->fetchAll();
    }

    /**
     * Create a new user
     */
    public function createUser($data) {

        $this->query("INSERT INTO _users (username, password_hash, email)
                       VALUES (:username, :password_hash, :email)");
        $this->bind(':username', $data['username']);
        $this->bind(':password_hash', $data['password_hash']);
        $this->bind(':email', $data['email']);
        $this->execute();

        return $this->lastInsertId();
    }

}
