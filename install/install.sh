#!/usr/bin/env bash

set -euo pipefail

# ============================================================================
# BluePrint Framework - Server Install Script (Amazon Linux 2023)
# ============================================================================
#
# INSTALLS:
# - PHP 8.4 and extensions (MySQL, GD, XML, etc.) from Amazon Linux repos
# - Caddy web server (from COPR repository)
# - Composer (PHP dependency manager)
# - Git (for repository cloning)
# - Cron (for scheduled tasks)
# - MariaDB/MySQL client (for database operations)
#
# CONFIGURES:
# - PHP-FPM to run with Caddy via Unix socket
# - PHP-FPM user/group as 'apache' (Amazon Linux standard)
# - Timezone set to Europe/London
# - Caddy web server with domain configuration
# - URL routing to index.php for PHP MVC framework
#
# SETS UP:
# - Web directory (/var/www/blueprint) with proper ownership
# - Cache and logs directories for application use
# - PHP session directories
# - File permissions for ec2-user, apache, and caddy users
#
# OPTIONAL:
# - Repository cloning via HTTPS (pass REPO_HTTPS_URL env var)
# - 1GB swap file creation
#
# ============================================================================

# Usage (as root):
# sudo bash install.sh
#
# With repository cloning:
# sudo REPO_HTTPS_URL="https://github.com/user/blueprint.git" \
#      GIT_USER="<USERNAME>" \
#      GIT_TOKEN="<TOKEN>" \
#      bash install.sh

if [[ "$(id -u)" -ne 0 ]]; then
  echo "This script must be run as root" >&2
  exit 1
fi

# ============================================================================
# Step 1: Update Base System
# ============================================================================

echo "==> Updating base system"
dnf -y update

# ============================================================================
# Step 2: Install Prerequisites
# ============================================================================

echo "==> Installing tooling prerequisites"
dnf -y install dnf-plugins-core tar unzip acl

# ============================================================================
# Step 3: Install PHP 8.4
# ============================================================================

echo "==> Installing PHP (Amazon Linux 2023 repos)"
dnf -y install \
  php php-cli php-fpm \
  php-common php-opcache php-pdo php-mysqlnd \
  php-json php-mbstring php-xml php-gd php-curl php-zip \
  php-bcmath php-sodium || true

echo "==> PHP version installed:"
php -v || true
if ! php -v 2>/dev/null | grep -q "PHP 8.4"; then
  echo "WARNING: PHP 8.4 not available on AL2023 repos. Installed: $(php -r 'echo PHP_VERSION;' 2>/dev/null || echo unknown)" >&2
  echo "         If strict 8.4 is required, use Rocky/RHEL 9 with Remi or containerized PHP-FPM 8.4." >&2
fi

# ============================================================================
# Step 4: Configure PHP-FPM
# ============================================================================

echo "==> Configuring PHP-FPM to run with Caddy"
PHP_FPM_CONF="/etc/php-fpm.d/www.conf"
if [[ -f "$PHP_FPM_CONF" ]]; then
  # Pool user/group -> apache/apache (Amazon Linux uses apache, not www-data)
  sed -ri 's|^\s*user\s*=.*$|user = apache|' "$PHP_FPM_CONF"
  sed -ri 's|^\s*group\s*=.*$|group = apache|' "$PHP_FPM_CONF"

  # Listen on unix socket, proper ownership and perms
  sed -ri 's|^\s*;?\s*listen\s*=.*$|listen = /run/php-fpm/www.sock|' "$PHP_FPM_CONF"
  grep -q '^listen.owner' "$PHP_FPM_CONF" && sed -ri 's|^\s*;?\s*listen.owner\s*=.*$|listen.owner = apache|' "$PHP_FPM_CONF" || echo 'listen.owner = apache' >> "$PHP_FPM_CONF"
  grep -q '^listen.group' "$PHP_FPM_CONF" && sed -ri 's|^\s*;?\s*listen.group\s*=.*$|listen.group = caddy|' "$PHP_FPM_CONF" || echo 'listen.group = caddy' >> "$PHP_FPM_CONF"
  grep -q '^listen.mode'  "$PHP_FPM_CONF" && sed -ri 's|^\s*;?\s*listen.mode\s*=.*$|listen.mode = 0660|' "$PHP_FPM_CONF"  || echo 'listen.mode = 0660'  >> "$PHP_FPM_CONF"

  # Add caddy to ACL users so it can access the socket
  if grep -q '^listen.acl_users' "$PHP_FPM_CONF"; then
    sed -ri 's|^listen.acl_users\s*=.*$|listen.acl_users = apache,nginx,caddy|' "$PHP_FPM_CONF"
  else
    echo 'listen.acl_users = apache,nginx,caddy' >> "$PHP_FPM_CONF"
  fi
fi

# ============================================================================
# Step 5: Set Timezone
# ============================================================================

echo "==> Setting timezone to Europe/London"
timedatectl set-timezone Europe/London || true

# ============================================================================
# Step 6: Install Caddy Web Server
# ============================================================================

echo "==> Installing Caddy from COPR"
dnf -y install 'dnf-command(copr)'
dnf -y copr enable @caddy/caddy epel-9-x86_64 || true
dnf -y install caddy

echo "==> Caddy configuration directories"
mkdir -p /etc/caddy/conf.d /var/log/caddy
chown -R root:root /etc/caddy
chmod 755 /etc/caddy
chmod 775 /etc/caddy/conf.d
chown -R caddy:caddy /var/log/caddy
chmod 755 /var/log/caddy

# ============================================================================
# Step 7: Install MariaDB/MySQL Client
# ============================================================================

echo "==> Installing MariaDB client"
dnf -y install mariadb105 || dnf -y install mariadb || true

# ============================================================================
# Step 8: Install Git
# ============================================================================

echo "==> Installing Git"
dnf -y install git

# ============================================================================
# Step 9: Install Composer
# ============================================================================

echo "==> Installing Composer"
EXPECTED_SIGNATURE=$(curl -fsSL https://composer.github.io/installer.sig)
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
ACTUAL_SIGNATURE=$(php -r "echo hash_file('sha384', 'composer-setup.php');")
if [ "$EXPECTED_SIGNATURE" = "$ACTUAL_SIGNATURE" ]; then
  php composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
  rm -f composer-setup.php
else
  echo 'Composer installer signature mismatch' >&2
  rm -f composer-setup.php
fi

# ============================================================================
# Step 10: Set Up Users and Groups
# ============================================================================

echo "==> Ensuring apache group and memberships (Amazon Linux standard)"
id apache &>/dev/null || (groupadd --system apache && useradd --system --gid apache --shell /sbin/nologin apache || true)
usermod -a -G apache caddy || true
id ec2-user &>/dev/null && usermod -a -G apache ec2-user || true

# ============================================================================
# Step 11: Set Up Web Root and Permissions
# ============================================================================

echo "==> Web root layout and permissions (/var/www)"
target_dir=/var/www/blueprint
webroot_dir=/var/www/blueprint/public

# Ensure /var/www exists and has proper permissions
mkdir -p /var/www
chown ec2-user:apache /var/www
chmod 775 /var/www
setfacl -m u:ec2-user:rwX -m u:apache:rwX /var/www || true
setfacl -d -m u:ec2-user:rwX -m u:apache:rwX /var/www || true

# Optional repository cloning
CLONE_ATTEMPTED=0
if [ -n "${REPO_HTTPS_URL:-}" ]; then
  echo "-> Repo URL provided; removing any existing $target_dir before clone"
  rm -rf "$target_dir" || true

  echo "==> Auto-deploy repository"
  if [ -n "${GIT_USER:-}" ] && [ -n "${GIT_TOKEN:-}" ]; then
    echo "-> Cloning via HTTPS with provided credentials"
    proto_part="${REPO_HTTPS_URL%%://*}://"
    rest_part="${REPO_HTTPS_URL#*://}"
    auth_url="${proto_part}${GIT_USER}:${GIT_TOKEN}@${rest_part}"
    if sudo -u ec2-user git clone "$auth_url" "$target_dir" 2>&1; then
      CLONE_ATTEMPTED=1
      echo "-> Clone successful"
    else
      echo "-> Clone failed, will create scaffold directory instead"
    fi
  else
    echo "-> Cloning via HTTPS (public or SSH key auth)"
    if sudo -u ec2-user git clone "$REPO_HTTPS_URL" "$target_dir" 2>&1; then
      CLONE_ATTEMPTED=1
      echo "-> Clone successful"
    else
      echo "-> Clone failed, will create scaffold directory instead"
    fi
  fi

  # Post-clone permissions and Composer install
  if [ "$CLONE_ATTEMPTED" = "1" ] && [ -d "$target_dir" ]; then
    chown -R ec2-user:apache "$target_dir" || true
    find "$target_dir" -type d -exec chmod 2775 {} \; || true
    find "$target_dir" -type f -exec chmod 664 {} \; || true
    setfacl -R -m u:ec2-user:rwX -m u:apache:rwX -m g:caddy:rX "$target_dir" || true
    setfacl -R -d -m u:ec2-user:rwX -m u:apache:rwX -m g:caddy:rX "$target_dir" || true

    if [ -f "$target_dir/composer.json" ]; then
      echo "-> Running composer install"
      if [ -f /usr/local/bin/composer ]; then
        sudo -u ec2-user bash -lc "cd '$target_dir' && /usr/local/bin/composer install" || true
      else
        echo "WARNING: composer not found, skipping dependency installation"
      fi
    fi

    systemctl reload caddy || systemctl restart caddy || true
    sleep 2
  fi
fi

# Create directory structure if it doesn't exist
if [ ! -d "$target_dir" ]; then
  mkdir -p "$webroot_dir"
  chown -R ec2-user:apache "$target_dir" || true
fi

# Set ownership and permissions
chown -R ec2-user:apache "$target_dir" || true
find "$target_dir" -type d -exec chmod 2775 {} \; || true
find "$target_dir" -type f -exec chmod 664 {} \; || true
[ -d "$webroot_dir" ] || mkdir -p "$webroot_dir"
chmod 2775 "$target_dir" "$webroot_dir" || true
setfacl -R -m u:ec2-user:rwX -m u:apache:rwX -m g:caddy:rX "$target_dir" || true
setfacl -R -d -m u:ec2-user:rwX -m u:apache:rwX -m g:caddy:rX "$target_dir" || true

# Create a basic index.php only if webroot is empty
if [ -z "$(ls -A "$webroot_dir" 2>/dev/null)" ]; then
  cat >"$webroot_dir/index.php" <<'PHP'
<!DOCTYPE html>
<html>
<head>
    <title>BluePrint - Test Page</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        h1 { color: #2c3e50; }
        .info { background: #ecf0f1; padding: 15px; border-radius: 5px; margin: 20px 0; }
        .success { color: #27ae60; font-weight: bold; }
    </style>
</head>
<body>
    <h1>BluePrint Server</h1>
    <div class="info">
        <p class="success">PHP is working!</p>
        <p>PHP Version: <?php echo phpversion(); ?></p>
        <p>Server Time: <?php echo date("Y-m-d H:i:s"); ?></p>
    </div>
    <p>If you can see this page, your Caddy + PHP-FPM setup is working correctly.</p>
</body>
</html>
PHP
  chown ec2-user:apache "$webroot_dir/index.php"
  chmod 664 "$webroot_dir/index.php"
fi

# ============================================================================
# Step 12: PHP Session and Cache Directories
# ============================================================================

echo "==> PHP session/cache directories"
mkdir -p /var/lib/php/session /var/lib/php/wsdlcache
chown -R apache:apache /var/lib/php/session /var/lib/php/wsdlcache
chmod 770 /var/lib/php/session /var/lib/php/wsdlcache

echo "-> Setting up application cache and logs directories"
if [ -d "$target_dir" ]; then
  # Cache directory (for rate limiter, lock files, etc.)
  mkdir -p "$target_dir/app/cache"
  chown -R ec2-user:apache "$target_dir/app/cache" || true
  chmod 2775 "$target_dir/app/cache" || true
  setfacl -R -m u:ec2-user:rwX -m u:apache:rwX -m u:caddy:rwX "$target_dir/app/cache" || true
  setfacl -R -d -m u:ec2-user:rwX -m u:apache:rwX -m u:caddy:rwX "$target_dir/app/cache" || true

  # Logs directory
  mkdir -p "$target_dir/logs"
  chown -R ec2-user:apache "$target_dir/logs" || true
  chmod 2775 "$target_dir/logs" || true
  setfacl -R -m u:ec2-user:rwX -m u:apache:rwX -m u:caddy:rwX "$target_dir/logs" || true
  setfacl -R -d -m u:ec2-user:rwX -m u:apache:rwX -m u:caddy:rwX "$target_dir/logs" || true
fi

# ============================================================================
# Step 13: Configure Caddy
# ============================================================================

echo "==> Writing Caddyfile"
cat >/etc/caddy/Caddyfile <<'CADDYSITE'
blueprint.local {
    root * /var/www/blueprint/public
    encode gzip
    php_fastcgi unix//run/php-fpm/www.sock
    file_server
    try_files {path} {path}/ /index.php?{query}

    # Self-signed certificate (remove for production with public DNS)
    tls internal

    log {
        output file /var/log/caddy/blueprint.access.log
        format json
    }
}

# Fallback for IP or localhost access (HTTP only)
:80 {
    root * /var/www/blueprint/public
    php_fastcgi unix//run/php-fpm/www.sock
    file_server
    try_files {path} {path}/ /index.php?{query}
}
CADDYSITE

# ============================================================================
# Step 14: Create Database
# ============================================================================

echo "==> Creating blueprint database (if MySQL/MariaDB is available locally)"
if command -v mysql &>/dev/null; then
  # Check if MariaDB/MySQL server is running locally
  if systemctl is-active --quiet mariadb 2>/dev/null || systemctl is-active --quiet mysqld 2>/dev/null; then
    echo "-> Creating database 'blueprint' if it does not exist"
    mysql -u root -e "CREATE DATABASE IF NOT EXISTS blueprint CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" || true

    # Import schema if SQL file exists
    if [ -f "$target_dir/install/blueprint_structure.sql" ]; then
      echo "-> Importing database schema"
      mysql -u root blueprint < "$target_dir/install/blueprint_structure.sql" || true
    fi
  else
    echo "-> MySQL/MariaDB server not running locally; skipping database creation"
    echo "   Create database manually: mysql -u root -e \"CREATE DATABASE blueprint CHARACTER SET utf8mb4;\""
    echo "   Import schema: mysql -u root -p blueprint < install/blueprint_structure.sql"
  fi
else
  echo "-> MySQL client not found; skipping database creation"
  echo "   Install MariaDB server or connect to an external database"
fi

# ============================================================================
# Step 15: Enable and Start Services
# ============================================================================

echo "==> Enabling and starting services"
systemctl enable --now php-fpm

# Ensure Caddy log file exists
mkdir -p /var/log/caddy
touch /var/log/caddy/blueprint.access.log
chown -R caddy:caddy /var/log/caddy
chmod 755 /var/log/caddy
chmod 644 /var/log/caddy/blueprint.access.log

# Validate and start Caddy
echo "-> Validating Caddy configuration"
if caddy validate --config /etc/caddy/Caddyfile 2>&1; then
  echo "-> Caddy configuration valid"
  systemctl enable caddy
  if systemctl start caddy; then
    echo "-> Caddy started successfully"
  else
    echo "WARNING: First Caddy start attempt failed, retrying..."
    sleep 2
    if systemctl start caddy; then
      echo "-> Caddy started on retry"
    else
      echo "ERROR: Caddy failed to start. Check logs: journalctl -xeu caddy" >&2
      exit 1
    fi
  fi
else
  echo "ERROR: Caddy configuration is invalid!" >&2
  echo "Check /etc/caddy/Caddyfile and fix errors" >&2
  exit 1
fi

# ============================================================================
# Step 16: Install Cron
# ============================================================================

echo "==> Installing and enabling cron"
dnf -y install cronie
systemctl enable --now crond

# ============================================================================
# Step 17: Optional Swap
# ============================================================================

echo "==> Optional: creating 1GB swap if absent"
SWAPFILE=/swapfile
if ! swapon --show | grep -q "$SWAPFILE"; then
  fallocate -l 1G "$SWAPFILE" || dd if=/dev/zero of="$SWAPFILE" bs=1M count=1024
  chmod 600 "$SWAPFILE"
  mkswap "$SWAPFILE"
  swapon "$SWAPFILE"
  if ! grep -q "$SWAPFILE" /etc/fstab; then
    echo "$SWAPFILE none swap sw 0 0" >> /etc/fstab
  fi
fi

# ============================================================================
# Step 18: Final Verification
# ============================================================================

echo "==> Final service verification"
echo -n "Caddy: "; systemctl is-active caddy || true; caddy version || true
echo -n "PHP-FPM: "; systemctl is-active php-fpm || true; php -v | head -n1 || true
echo "Swap:"; swapon --show || true

echo ""
echo "==> Deployment status"
if [ -d "$target_dir/.git" ]; then
  echo "  Repository cloned successfully"
  if [ -d "$target_dir/vendor" ]; then
    echo "  Composer dependencies installed"
  else
    echo "  Composer dependencies may not be installed (vendor/ not found)"
  fi
else
  echo "  No repository found - scaffold only"
fi

echo ""
echo "==> Testing local connectivity"
sleep 2
HTTP_CODE=$(curl -s -k -o /dev/null -w "%{http_code}" http://localhost/ 2>/dev/null || echo "000")
if echo "$HTTP_CODE" | grep -qE "^200|^301|^302|^308|^404"; then
  echo "  HTTP endpoint responding (HTTP $HTTP_CODE)"
else
  echo "  HTTP endpoint not responding (HTTP $HTTP_CODE)"
fi

echo ""
echo "==> Installation completed!"
echo "Next steps:"
echo "1. Add 'YOUR_SERVER_IP blueprint.local' to your /etc/hosts"
echo "2. Test site: curl -k https://blueprint.local/"
echo "3. Configure database: Copy app/Config/template.php to app/Config/dev.php and edit"
echo "4. Import database: mysql -u root -p blueprint < install/blueprint_structure.sql"
echo "5. Install dependencies: composer install"
echo "6. For production: Remove 'tls internal' from /etc/caddy/Caddyfile and reload Caddy"
