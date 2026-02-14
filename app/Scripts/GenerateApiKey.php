<?php

/*
 * Generate API Key
 * Creates a new API key and optionally assigns it to a client name
 *
 * Usage:
 * php app/Scripts/GenerateApiKey.php [clientName] [keyName]
 *
 * Examples:
 * php app/Scripts/GenerateApiKey.php "My App" "Production Key"
 * php app/Scripts/GenerateApiKey.php "My App" "Test Key"
 */

// Set current namespace (matches folder structure)
namespace App\Scripts;

// Start timer
$start = microtime(true);

// Bootstrap the framework
$bootstrapFile = dirname(dirname(__FILE__)) . '/bootstrap.php';
require_once $bootstrapFile;

// Detect environment
$env = \App\Core\Environment::detect();

// ********  MAIN SCRIPT ACTIONS  ******** //

// Get client name from command line argument (optional)
$clientName = $argv[1] ?? null;
$keyName = $argv[2] ?? 'API Key';

// Generate API key
$apiKey = \App\Middleware\ApiAuth::generateApiKey();

echo "\n===========================================\n";
echo "  API Key Generated Successfully\n";
echo "===========================================\n\n";
echo "API Key: {$apiKey}\n";
echo "IMPORTANT: Save this key now. It is hashed before storage and cannot be retrieved later.\n\n";

// If client name provided, insert into database
if ($clientName) {

    // Instantiate model
    $db = new \App\Core\Model();

    // Hash the API key for storage (SHA-256)
    $apiKeyHash = hash('sha256', $apiKey);

    // Insert new API key (stored as SHA-256 hash)
    $db->query("
        INSERT INTO api_keys
        (client_name, key_name, api_key, enabled, created_at)
        VALUES
        (:client_name, :key_name, :api_key, 1, NOW())
    ");

    $db->bind(':client_name', $clientName);
    $db->bind(':key_name', $keyName);
    $db->bind(':api_key', $apiKeyHash);
    $db->execute();

    echo "API key created for client: {$clientName}\n";
    echo "Key name: {$keyName}\n";
    echo "Status: Enabled\n";
    echo "Rate limit: 1000 requests/hour (default)\n\n";

} else {
    echo "Note: To assign this key to a client, run:\n";
    echo "  php app/Scripts/GenerateApiKey.php [clientName] [keyName]\n";
    echo "\nExample:\n";
    echo "  php app/Scripts/GenerateApiKey.php \"My App\" \"Production Key\"\n\n";
}

echo "Authorization Header:\n";
echo "  Authorization: Bearer {$apiKey}\n\n";

// ********  END OF MAIN SCRIPT  ******** //

// End timer
$time_elapsed_secs = microtime(true) - $start;
$roundno = number_format($time_elapsed_secs, 2, '.', '');

echo "Script completed in {$roundno} seconds\n";
echo "===========================================\n\n";
