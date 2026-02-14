<?php

namespace App\Core;

/**
 * ScriptLock
 *
 * Provides file-based locking mechanism to prevent concurrent execution
 * of CLI scripts. Uses atomic file locking with stale lock detection.
 */
class ScriptLock
{
    private $lockFile;
    private $lockHandle;
    private $scriptName;
    private $maxLockAge;

    /**
     * Constructor - Attempts to acquire lock immediately
     *
     * @param string $lockIdentifier Base name for lock file (e.g., "queue_api")
     * @param string $scriptName Human-readable script name for error messages
     * @param int $maxLockAge Maximum age in seconds before lock is considered stale (default: 300)
     *
     * @throws \Exception If lock cannot be acquired (though typically exits instead)
     */
    public function __construct($lockIdentifier, $scriptName, $maxLockAge = 300)
    {
        $this->scriptName = $scriptName;
        $this->maxLockAge = $maxLockAge;
        $this->lockFile = APPROOT . '/cache/' . $lockIdentifier . '_lock.pid';
        $this->lockHandle = null;

        $this->acquireLock();
    }

    /**
     * Acquires the lock, handling stale locks and retries
     * Exits the script if lock cannot be acquired
     */
    private function acquireLock()
    {
        // Use atomic file locking to prevent race conditions
        $this->lockHandle = @fopen($this->lockFile, 'c+');

        if ($this->lockHandle === false) {
            // If we can't even open/create the lock file, exit
            echo "Failed to create lock file. Exiting.\n";
            exit(1);
        }

        // Try to acquire exclusive lock (non-blocking)
        if (!flock($this->lockHandle, LOCK_EX | LOCK_NB)) {
            // Couldn't acquire lock - check if it's stale
            $lockAge = time() - filemtime($this->lockFile);

            if ($lockAge < $this->maxLockAge) {
                // Lock is recent - another instance is running
                fclose($this->lockHandle);
                echo "{$this->scriptName} already running (lock age: {$lockAge}s). Exiting.\n";
                exit(0);
            }

            // Lock is stale - try to remove stale lock and retry
            echo "Stale lock detected (age: {$lockAge}s). Attempting to acquire...\n";
            fclose($this->lockHandle);

            // Remove stale lock file and retry once
            @unlink($this->lockFile);
            $this->lockHandle = @fopen($this->lockFile, 'c+');

            if ($this->lockHandle === false || !flock($this->lockHandle, LOCK_EX | LOCK_NB)) {
                if ($this->lockHandle !== false) fclose($this->lockHandle);
                echo "Could not acquire lock even after removing stale lock. Exiting.\n";
                exit(1);
            }
        }

        // Successfully acquired lock with PID tracking - write PID to lock file
        ftruncate($this->lockHandle, 0); // Clear existing content
        fwrite($this->lockHandle, getmypid());
        fflush($this->lockHandle); // Ensure it's written

        // Register shutdown function to clean up lock
        // Store references for closure to capture
        $lockHandle = $this->lockHandle;
        $lockFile = $this->lockFile;
        register_shutdown_function(function() use ($lockHandle, $lockFile) {
            if ($lockHandle !== null) {
                flock($lockHandle, LOCK_UN);
                fclose($lockHandle);
            }
            // Also remove lock file as backup cleanup
            @unlink($lockFile);
        });
    }

    /**
     * Releases the lock and cleans up the lock file
     */
    private function releaseLock()
    {
        if ($this->lockHandle !== null) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
        }
        // Also remove lock file as backup cleanup
        @unlink($this->lockFile);
    }
}

