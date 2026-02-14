<?php

/*
 * Environment config TEMPLATE
 * Copy this file to dev.php / prod.php / stg.php and fill in your values
 * (Specific to each environment)
 */


// Env name
define ('ENV_NAME', "dev");

// Site name
define ('SITENAME', 'BluePrint');

// Hard coded URL in case framework cannot access server host name (e.g. CLI etc.)
define('URL_HARDCODED_DOMAIN', 'blueprint.local');

// Admin site name
define ('ADMIN_SITENAME', 'BluePrint Admin');

// Admin site port
define ('ADMIN_PORT', "443");

// Admin site domain (for separate admin subdomain)
define ('ADMIN_DOMAIN', "admin.blueprint.local");

// Fixed username and password for admin site
// FIXED_ADMIN_PASS must be a password_hash() output, e.g.: password_hash('YourPassword', PASSWORD_DEFAULT)
define ('FIXED_ADMIN_USER', 'admin');
define ('FIXED_ADMIN_PASS', '$2y$10$ChangeThisToAPasswordHashOutput');

// Timezone
date_default_timezone_set("Europe/London");

// Alerting Email (to receive errors)
define ('ALERTS_EMAIL', 'your@email.com');

// Team alerts Email
define ('TEAM_ALERTS_EMAIL', 'your@email.com');

// DB Params
define ('DB_HOST', 'localhost');
define ('DB_USER', 'root');
define ('DB_PASS', '');
define ('DB_NAME', 'blueprint');

// Libsodium encryption key (generate with: bin2hex(sodium_crypto_secretbox_keygen()))
define ('HEXKEY', "");

// SMTP Settings
define ('SMTP_HOST', 'smtp.example.com');
define ('SMTP_USER', '');
define ('SMTP_PASS', '');
define ('SMTP_FROM', 'noreply@example.com');
define ('SMTP_NOREPLY', 'noreply@example.com');
define ('SMTP_PORT', '587');
define ('SMTP_SENDER', 'BluePrint App');
define ('SMTP_LOG', 'SMTP-error-log.txt');

// SMS API Settings
define ('SMS_API_URL', 'https://api.your-sms-provider.com/gateway/');
define ('SMS_FROM', 'BluePrint');
define ('SMS_USER', '');
define ('SMS_PASS', '');

// Trusted proxy IPs/CIDRs for X-Forwarded-For (comma-separated, e.g. '10.0.0.0/8,172.16.0.0/12')
define('TRUSTED_PROXIES', '');

// SPA-style navigation via htmx boost (true = enabled, false = traditional page loads)
define('HTMX_BOOST', true);

// Force HTTPS detection for session cookies
define('FORCE_HTTPS', false);

// Allowed iframe embedding domains (comma-separated, or '*' for all, or '' for same-origin only)
define('IFRAME_ALLOWED_DOMAINS', '');
