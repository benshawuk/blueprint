<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Script Helper Unit Tests
 * Tests the script() function validation logic without executing actual shell commands
 *
 * The script() function validates script names against a regex pattern,
 * checks that the resolved path stays within the Scripts directory,
 * and verifies the script file exists before attempting execution.
 */
class ScriptHelperTest extends TestCase
{
    /** @var string Path to temporary log file for capturing error_log output */
    private string $tempLogFile = '';

    protected function setUp(): void
    {
        parent::setUp();

        // Capture error_log output by setting a custom log destination via ini
        // We use a temporary file to capture error_log messages
        $this->tempLogFile = tempnam(sys_get_temp_dir(), 'script_test_');
        ini_set('error_log', $this->tempLogFile);
    }

    protected function tearDown(): void
    {
        // Clean up temp log file
        if (isset($this->tempLogFile) && file_exists($this->tempLogFile)) {
            @unlink($this->tempLogFile);
        }

        // Restore error_log setting
        ini_restore('error_log');

        parent::tearDown();
    }

    /**
     * Read captured error log messages from the temp file
     */
    private function getCapturedErrorLog(): string
    {
        if (isset($this->tempLogFile) && file_exists($this->tempLogFile)) {
            return file_get_contents($this->tempLogFile);
        }
        return '';
    }

    /**
     * Test that script names containing shell metacharacters are rejected
     *
     * The regex /^[a-zA-Z0-9_\-\/]+$/ should reject names with spaces,
     * semicolons, pipes, and other dangerous characters.
     */
    public function testRejectsInvalidScriptName(): void
    {
        $invalidNames = [
            'rm -rf /',        // spaces and slashes with command
            'foo;bar',         // semicolon (command separator)
            'foo|bar',         // pipe
            'foo&bar',         // background operator
            'foo$(whoami)',    // command substitution
            'foo`whoami`',     // backtick command substitution
            'script name',    // space in name
            'foo>bar',        // redirect
            'foo<bar',        // redirect
            '../../../etc/passwd; rm -rf /', // combined attack
        ];

        foreach ($invalidNames as $name) {
            // Clear the log file before each call
            file_put_contents($this->tempLogFile, '');

            // Call script() with invalid name - should return early
            @script($name);

            $logOutput = $this->getCapturedErrorLog();
            $this->assertStringContainsString(
                'Invalid script name rejected',
                $logOutput,
                "Script name '{$name}' should be rejected by regex validation"
            );
        }
    }

    /**
     * Test that path traversal attempts are rejected
     *
     * Even if the name passes the regex (dots are not in the regex charset),
     * names with '..' should be caught by the regex since '.' is not allowed.
     */
    public function testRejectsPathTraversal(): void
    {
        $traversalAttempts = [
            '../../etc/passwd',  // dots are not in [a-zA-Z0-9_\-\/]
            '../Scripts/Queue',  // dots not allowed
            'foo/../bar',        // dots not allowed
        ];

        foreach ($traversalAttempts as $name) {
            // Clear the log file before each call
            file_put_contents($this->tempLogFile, '');

            @script($name);

            $logOutput = $this->getCapturedErrorLog();

            // These should be rejected by the regex since '.' is not in the allowed charset
            $this->assertStringContainsString(
                'Invalid script name rejected',
                $logOutput,
                "Path traversal attempt '{$name}' should be rejected"
            );
        }
    }

    /**
     * Test that a valid script name format passes the regex validation
     *
     * A name matching /^[a-zA-Z0-9_\-\/]+$/ should not trigger the
     * "Invalid script name rejected" error. It may still fail at the
     * file existence check, but the regex gate should be passed.
     */
    public function testAcceptsValidScriptName(): void
    {
        // Clear the log file
        file_put_contents($this->tempLogFile, '');

        // 'SomeValidScript' matches the regex pattern
        @script('SomeValidScript');

        $logOutput = $this->getCapturedErrorLog();

        // Should NOT contain the regex rejection message
        $this->assertStringNotContainsString(
            'Invalid script name rejected',
            $logOutput,
            "'SomeValidScript' should pass regex validation"
        );

        // It should however fail at the file existence check since the script does not exist
        $this->assertStringContainsString(
            'Script file does not exist',
            $logOutput,
            "'SomeValidScript' should fail because the file does not exist"
        );
    }

    /**
     * Test that a valid-format script name that does not correspond to an actual file
     * is rejected at the file existence check
     *
     * The function should log an error about the file not existing and return early.
     */
    public function testRejectsNonExistentScript(): void
    {
        $nonExistentNames = [
            'NonExistentScript',
            'FakeModule',
            'Missing-Script',
            'sub/path/NoFile',
        ];

        foreach ($nonExistentNames as $name) {
            // Clear the log file
            file_put_contents($this->tempLogFile, '');

            @script($name);

            $logOutput = $this->getCapturedErrorLog();

            // Should pass regex validation
            $this->assertStringNotContainsString(
                'Invalid script name rejected',
                $logOutput,
                "Script name '{$name}' should pass regex validation"
            );

            // Should fail at file existence check
            $this->assertStringContainsString(
                'Script file does not exist',
                $logOutput,
                "Script name '{$name}' should be rejected because file does not exist"
            );
        }
    }

    /**
     * Test that names with only allowed characters pass the regex
     *
     * Verifies the regex pattern /^[a-zA-Z0-9_\-\/]+$/ accepts the
     * expected character classes.
     */
    public function testRegexAcceptsAllowedCharacterClasses(): void
    {
        $validFormatNames = [
            'Queue',                    // simple alpha
            'GenerateApiKey',           // mixed case
            'my-script',                // hyphen
            'my_script',                // underscore
            'sub/folder/Script',        // forward slashes (subdirectories)
            'Script123',                // alphanumeric
            'ALLCAPS',                  // uppercase only
            'a',                        // single character
        ];

        foreach ($validFormatNames as $name) {
            // Clear the log file
            file_put_contents($this->tempLogFile, '');

            @script($name);

            $logOutput = $this->getCapturedErrorLog();

            // None of these should trigger the regex rejection
            $this->assertStringNotContainsString(
                'Invalid script name rejected',
                $logOutput,
                "Script name '{$name}' should pass regex validation"
            );
        }
    }

    /**
     * Test that an existing script passes all validation checks
     *
     * Uses a known script from the Scripts directory (Queue) to verify
     * that a real script passes both the regex and file existence checks.
     * The function will proceed to attempt execution, but we only care
     * that validation passed.
     */
    public function testExistingScriptPassesValidation(): void
    {
        // Clear the log file
        file_put_contents($this->tempLogFile, '');

        // 'Queue' is a real script in app/Scripts/Queue.php
        @script('Queue');

        $logOutput = $this->getCapturedErrorLog();

        // Should not contain any rejection messages
        $this->assertStringNotContainsString(
            'Invalid script name rejected',
            $logOutput,
            "'Queue' should pass regex validation"
        );
        $this->assertStringNotContainsString(
            'Script file does not exist',
            $logOutput,
            "'Queue' should pass file existence check"
        );
        $this->assertStringNotContainsString(
            'Script path escapes scripts directory',
            $logOutput,
            "'Queue' should pass path containment check"
        );
    }
}
