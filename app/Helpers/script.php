<?php

/*
 * <script> - Trigger a script to be executed in a different process (in CLI env)
 * Usage:  script("Queue");
 * Compatibility: Unix/Linux systems only (won't work in Windows environments!)
 */


 function script($script) {

   // Validate script name - only allow alphanumeric, hyphens, underscores, and forward slashes
   if (!preg_match('/^[a-zA-Z0-9_\-\/]+$/', $script)) {
       error_log("script(): Invalid script name rejected: " . $script);
       return;
   }

   // Script with full path - resolve to canonical path
   $scriptsDir = realpath(APPROOT . '/Scripts');
   $fullscript = realpath(APPROOT . '/Scripts/' . $script . '.php');

   // Verify the resolved path exists and is within the scripts directory
   if ($fullscript === false || !is_file($fullscript)) {
       error_log("script(): Script file does not exist: " . APPROOT . '/Scripts/' . $script . '.php');
       return;
   }
   if (strpos($fullscript, $scriptsDir) !== 0) {
       error_log("script(): Script path escapes scripts directory: " . $fullscript);
       return;
   }

   // Catch-all log file
   $logfile = 'Script-' . $script . '-output.txt';
   $logfilepath = LOGPATH . $logfile;

   // Insert logger datetime into script
   logger("", $logfile, "script");

   // PHP Binary path - Find the CLI binary (not php-fpm!)
   // Important: In web context, PHP_BINARY often points to php-fpm which can't execute scripts
   $php = '';

   // Use PHP_BINARY only if it's not php-fpm
   if (defined('PHP_BINARY') && PHP_BINARY && strpos(PHP_BINARY, 'php-fpm') === false) {
       $php = PHP_BINARY;
   }

   // If empty or is php-fpm, try which php (works on both macOS and Linux)
   if (empty($php)) {
       $php = trim(exec("which php 2>/dev/null"));
   }

   // If still empty, try common locations (covers most Linux distributions and macOS)
   if (empty($php)) {
       $commonLocations = [
           '/usr/bin/php',                              // Standard Linux location (Amazon Linux, Ubuntu, etc.)
           '/usr/local/bin/php',                        // Alternative Linux/macOS location
           '/opt/homebrew/bin/php',                     // macOS Homebrew (Apple Silicon) - symlink
           //'/opt/homebrew/Cellar/php/8.4.13/bin/php',   // macOS Homebrew direct path (fallback if symlink breaks)
           '/usr/local/opt/php/bin/php'                 // macOS Homebrew (Intel)
       ];
       foreach ($commonLocations as $location) {
           if (file_exists($location) && is_executable($location)) {
               $php = $location;
               break;
           }
       }
   }

   // Last resort: if PHP_BINARY is php-fpm, derive the CLI path from it
   if (empty($php) && defined('PHP_BINARY') && strpos(PHP_BINARY, 'php-fpm') !== false) {
       $php = str_replace('/sbin/php-fpm', '/bin/php', PHP_BINARY);
       if (!file_exists($php)) {
           $php = '';
       }
   }

   // Abort if no PHP binary was found
   if (empty($php)) {
       error_log("script(): Unable to locate PHP CLI binary");
       return;
   }

   // Build command - Works on both Linux and macOS
   // Use nohup to fully detach process so it continues after parent exits
   // Redirect stdout, stderr, and stdin for complete independence
   // Use escapeshellarg() on all interpolated values to prevent command injection
   $command = "(nohup " . escapeshellarg($php) . " " . escapeshellarg($fullscript) . " >> " . escapeshellarg($logfilepath) . " 2>&1 </dev/null &) 2>/dev/null";

   // Execute script in fully detached background process
   putenv("SHELL=/bin/bash");
   shell_exec($command);

}