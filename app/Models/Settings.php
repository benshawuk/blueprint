<?php

/*
 * Settings Model
 * Manages application settings stored in the database
 */

namespace App\Models;

use App\Core\Model;

class Settings extends Model {

    /**
     * Get all settings
     */
    public function settings() {

        $this->query("SELECT * FROM settings");
        return $this->fetchAll();
    }

    /**
     * Get a single setting by key
     */
    public function setting($key) {

        $this->query("SELECT * FROM settings WHERE setting = :setting");
        $this->bind(':setting', $key);
        return $this->fetch();
    }

    /**
     * Update a setting value
     */
    public function updateSetting($key, $value) {

        $this->query("UPDATE settings SET value = :value WHERE setting = :setting");
        $this->bind(':value', $value);
        $this->bind(':setting', $key);
        $this->execute();
    }

}
