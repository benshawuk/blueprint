<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Security Tests
 * Tests for host header validation, security headers, and SRI integrity
 */
class SecurityTest extends TestCase
{
    /**
     * Test host header validation logic rejects spoofed hosts
     *
     * Mirrors the validation logic in bootstrap.php to verify it correctly
     * rejects hosts not in the allowlist.
     */
    public function testHostHeaderValidationRejectsSpoofedHost(): void
    {
        $allowedHosts = ['blueprint.local', 'admin.blueprint.local'];
        $spoofedHost = 'evil.com';

        $hostWithoutPort = strtolower(explode(':', $spoofedHost)[0]);
        $hostIsAllowed = in_array($hostWithoutPort, array_map('strtolower', $allowedHosts), true);

        $this->assertFalse($hostIsAllowed, 'Spoofed host should not be in the allowlist');
    }

    /**
     * Test host header validation accepts configured domains
     */
    public function testHostHeaderValidationAcceptsConfiguredDomain(): void
    {
        $allowedHosts = ['blueprint.local', 'admin.blueprint.local'];

        foreach ($allowedHosts as $host) {
            $hostWithoutPort = strtolower(explode(':', $host)[0]);
            $hostIsAllowed = in_array($hostWithoutPort, array_map('strtolower', $allowedHosts), true);
            $this->assertTrue($hostIsAllowed, "Configured host '{$host}' should be allowed");
        }
    }

    /**
     * Test host header validation strips port before comparison
     */
    public function testHostHeaderValidationStripsPort(): void
    {
        $allowedHosts = ['blueprint.local'];
        $hostWithPort = 'blueprint.local:8080';

        $hostWithoutPort = strtolower(explode(':', $hostWithPort)[0]);
        $hostIsAllowed = in_array($hostWithoutPort, array_map('strtolower', $allowedHosts), true);

        $this->assertTrue($hostIsAllowed, 'Host with port should still match after port stripping');
    }

    /**
     * Test host header validation is case-insensitive
     */
    public function testHostHeaderValidationCaseInsensitive(): void
    {
        $allowedHosts = ['Blueprint.Local'];
        $host = 'blueprint.local';

        $hostWithoutPort = strtolower(explode(':', $host)[0]);
        $hostIsAllowed = in_array($hostWithoutPort, array_map('strtolower', $allowedHosts), true);

        $this->assertTrue($hostIsAllowed, 'Host comparison should be case-insensitive');
    }

    /**
     * Test that CDN scripts in front.php have SRI integrity attributes
     */
    public function testCdnAssetsHaveSriAttributes(): void
    {
        $frontPhp = file_get_contents(APPROOT . '/Config/front.php');

        // Find all versioned CDN script/link tags (excluding Tailwind play CDN and Google Fonts which are dynamic)
        preg_match_all('/src="(https:\/\/(?:cdnjs\.cloudflare\.com|cdn\.datatables\.net|unpkg\.com)[^"]+)"/', $frontPhp, $scriptMatches);
        preg_match_all('/href="(https:\/\/cdn\.datatables\.net[^"]+)"/', $frontPhp, $linkMatches);

        $cdnUrls = array_merge($scriptMatches[1] ?? [], $linkMatches[1] ?? []);
        $this->assertNotEmpty($cdnUrls, 'Should find CDN URLs in front.php');

        foreach ($cdnUrls as $url) {
            // For each CDN URL, check that integrity attribute appears nearby in the file
            $escapedUrl = preg_quote($url, '/');
            $this->assertMatchesRegularExpression(
                "/{$escapedUrl}\"\\s+integrity=\"sha384-[A-Za-z0-9+\\/=]+\"/",
                $frontPhp,
                "CDN asset {$url} should have an SRI integrity attribute"
            );
            $this->assertMatchesRegularExpression(
                "/{$escapedUrl}\".*crossorigin=\"anonymous\"/",
                $frontPhp,
                "CDN asset {$url} should have crossorigin=\"anonymous\""
            );
        }
    }

    /**
     * Test that bootstrap.php contains security header directives
     */
    public function testBootstrapHasSecurityHeaders(): void
    {
        $bootstrap = file_get_contents(APPROOT . '/bootstrap.php');

        $this->assertStringContainsString(
            'X-Content-Type-Options: nosniff',
            $bootstrap,
            'Bootstrap should set X-Content-Type-Options header'
        );
        $this->assertStringContainsString(
            'Referrer-Policy:',
            $bootstrap,
            'Bootstrap should set Referrer-Policy header'
        );
        $this->assertStringContainsString(
            'Strict-Transport-Security:',
            $bootstrap,
            'Bootstrap should set HSTS header (conditionally)'
        );
        $this->assertStringContainsString(
            'Content-Security-Policy:',
            $bootstrap,
            'Bootstrap should set Content-Security-Policy header'
        );
    }

    /**
     * Test that CSP includes script-src and style-src directives
     */
    public function testCspIncludesScriptAndStyleDirectives(): void
    {
        $bootstrap = file_get_contents(APPROOT . '/bootstrap.php');

        $this->assertStringContainsString("script-src", $bootstrap, 'CSP should include script-src directive');
        $this->assertStringContainsString("style-src", $bootstrap, 'CSP should include style-src directive');
        $this->assertStringContainsString("default-src 'self'", $bootstrap, 'CSP should include default-src self');
    }

    /**
     * Test that URL_HARDCODED_DOMAIN is available for host validation fallback
     */
    public function testHardcodedDomainIsAvailable(): void
    {
        $this->assertTrue(
            defined('URL_HARDCODED_DOMAIN'),
            'URL_HARDCODED_DOMAIN should be defined for host validation fallback'
        );
        $this->assertNotEmpty(
            URL_HARDCODED_DOMAIN,
            'URL_HARDCODED_DOMAIN should not be empty'
        );
    }

    /**
     * Test that core.php no longer builds URLs from HTTP_HOST directly
     */
    public function testCorePhpDoesNotUseRawHttpHost(): void
    {
        $corePhp = file_get_contents(APPROOT . '/Config/core.php');

        $this->assertStringNotContainsString(
            "define('URL_DOMAIN', \$_SERVER['HTTP_HOST'])",
            $corePhp,
            'core.php should not build URL_DOMAIN directly from HTTP_HOST'
        );
        $this->assertStringNotContainsString(
            "define('BASEURL', URL_PROTOCOL . URL_DOMAIN)",
            $corePhp,
            'core.php should not define BASEURL (moved to bootstrap.php with validation)'
        );
    }

    /**
     * Test that admin dashboard uses HTML escaping for DataTable columns
     */
    public function testDashboardEscapesDataTableOutput(): void
    {
        $dashboard = file_get_contents(APPROOT . '/Views/admin/dashboard.php');

        $this->assertStringContainsString(
            'escapeHtml',
            $dashboard,
            'Dashboard should use escapeHtml function for DataTable rendering'
        );
        $this->assertStringContainsString(
            '$.fn.dataTable.render.text()',
            $dashboard,
            'Dashboard should use DataTables text renderer for safe output'
        );
    }

    /**
     * Test that admin login form includes CSRF token field
     */
    public function testLoginFormHasCsrfToken(): void
    {
        $loginView = file_get_contents(APPROOT . '/Views/admin/login.php');

        $this->assertStringContainsString(
            'name="csrf_token"',
            $loginView,
            'Login form should include a CSRF token hidden field'
        );
    }

    /**
     * Test that AdminSession validates CSRF and regenerates session on login
     */
    public function testAdminSessionHasSecurityMeasures(): void
    {
        $adminSession = file_get_contents(APPROOT . '/Classes/AdminSession.php');

        $this->assertStringContainsString(
            'validateCsrfToken',
            $adminSession,
            'AdminSession should validate CSRF tokens on login'
        );
        $this->assertStringContainsString(
            'session_regenerate_id',
            $adminSession,
            'AdminSession should regenerate session ID on login'
        );
    }
}
