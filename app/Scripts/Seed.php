<?php

/*
 * Database Seeder
 * Seeds the database with default settings and demo data
 *
 * Usage:
 * php app/Scripts/Seed.php           # Seed all tables
 * php app/Scripts/Seed.php settings  # Seed only settings
 * php app/Scripts/Seed.php items     # Seed only demo items
 */

namespace App\Scripts;

// Start timer
$start = microtime(true);

// Bootstrap the framework
$bootstrapFile = dirname(dirname(__FILE__)) . '/bootstrap.php';
require_once $bootstrapFile;

// Detect environment
$env = \App\Core\Environment::detect();

// ********  MAIN SCRIPT ACTIONS  ******** //

$db = new \App\Core\Model();

// Get optional table argument
$table = $argv[1] ?? 'all';

echo "\n===========================================\n";
echo "  BluePrint Database Seeder\n";
echo "===========================================\n\n";

// Seed settings
if ($table === 'all' || $table === 'settings') {

    echo "Seeding settings...\n";

    $settings = [
        ['maintenance_mode', '0'],
        ['site_version', FW_VERS],
    ];

    foreach ($settings as [$key, $value]) {

        // Insert or update (upsert)
        $db->query("INSERT INTO settings (setting, value) VALUES (:setting, :value)
                     ON DUPLICATE KEY UPDATE value = :value2");
        $db->bind(':setting', $key);
        $db->bind(':value', $value);
        $db->bind(':value2', $value);
        $db->execute();

        echo "  - {$key} = {$value}\n";
    }

    echo "Settings seeded.\n\n";
}

// Seed demo items
if ($table === 'all' || $table === 'items') {

    echo "Seeding demo items...\n";

    $items = [
        ['Sample Item 1', 'This is the first sample item. It is currently active and ready for use.', 'active'],
        ['Sample Item 2', 'This is the second sample item. It has been marked as inactive.', 'inactive'],
        ['Sample Item 3', 'This is the third sample item. It is still in draft status.', 'draft'],
    ];

    foreach ($items as [$title, $description, $status]) {

        $db->query("INSERT INTO items (title, description, status) VALUES (:title, :description, :status)");
        $db->bind(':title', $title);
        $db->bind(':description', $description);
        $db->bind(':status', $status);
        $db->execute();

        echo "  - {$title} ({$status})\n";
    }

    echo "Demo items seeded.\n\n";
}

// ********  END OF MAIN SCRIPT  ******** //

$time_elapsed_secs = microtime(true) - $start;
$roundno = number_format($time_elapsed_secs, 2, '.', '');

echo "Seeding completed in {$roundno} seconds\n";
echo "===========================================\n\n";
