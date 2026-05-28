#!/bin/bash
# Placxia — MySQL Root Password Reset
# Run this in your Terminal: bash reset_mysql.sh

MYSQL="/usr/local/mysql/bin/mysql"
MYSQLADMIN="/usr/local/mysql/bin/mysqladmin"
PLIST="/Library/LaunchDaemons/com.oracle.oss.mysql.mysqld.plist"
INIT_FILE="/tmp/placxia_reset.sql"
NEW_PASS="placxia123"

echo "╔══════════════════════════════════════════╗"
echo "║     Placxia — MySQL Password Reset       ║"
echo "╚══════════════════════════════════════════╝"
echo ""
echo "This will reset MySQL root password to: $NEW_PASS"
echo "Your macOS login password is required (for sudo)."
echo ""

# Write the init-file SQL
cat > "$INIT_FILE" << SQL
ALTER USER 'root'@'localhost' IDENTIFIED BY '${NEW_PASS}';
FLUSH PRIVILEGES;
SQL

echo "Step 1/4 — Stopping MySQL service..."
sudo launchctl unload "$PLIST" 2>&1
sleep 2

echo "Step 2/4 — Starting MySQL with init-file to reset password..."
sudo /usr/local/mysql/bin/mysqld --user=_mysql --init-file="$INIT_FILE" --daemonize 2>&1
sleep 3

echo "Step 3/4 — Restarting MySQL service..."
sudo launchctl load "$PLIST" 2>&1
sleep 3

echo "Step 4/4 — Verifying new password..."
"$MYSQL" -u root -p"$NEW_PASS" -e "SELECT 'Login successful!' AS result;" 2>&1

if [ $? -eq 0 ]; then
    # Save password to db.local.php
    cat > "/Users/mayank/.gemini/antigravity/scratch/placxia/config/db.local.php" << EOF
<?php
// Auto-generated — do not commit
define('DB_PASS', '${NEW_PASS}');
EOF
    echo ""
    echo "✅ Password reset to: $NEW_PASS"
    echo "✅ Saved to config/db.local.php"
    echo ""
    echo "Now run: cd /Users/mayank/.gemini/antigravity/scratch/placxia && bash setup_db.sh $NEW_PASS"
else
    echo "❌ Password reset may not have worked. Try starting mysqld manually."
fi

rm -f "$INIT_FILE"
