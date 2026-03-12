#!/bin/bash
set -e

# Automated setup script run inside the built web image.
# - downloads Moodle if missing
# - copies plugins from /mnt/moodle-plugins
# - prepares moodledata
# - optionally runs the non-interactive CLI installer when DB is ready

MOODLE_DIR=/var/www/html
MOODLEDATA_DIR=${MOODLEDATA_DIR:-/var/moodledata}
MOODLE_DOWNLOAD_URL="https://download.moodle.org/stable/latest/moodle-latest.tgz"

DB_HOST=${DB_HOST:-db}
DB_NAME=${DB_NAME:-moodle}
DB_USER=${DB_USER:-moodle}
DB_PASS=${DB_PASS:-moodle}
MOODLE_WWWROOT=${MOODLE_WWWROOT:-http://localhost:8080}
MOODLE_SITE_FULLNAME=${MOODLE_SITE_FULLNAME:-"Moodle Site"}
MOODLE_SITE_SHORTNAME=${MOODLE_SITE_SHORTNAME:-moodle}
MOODLE_ADMIN_USER=${MOODLE_ADMIN_USER:-admin}
MOODLE_ADMIN_PASS=${MOODLE_ADMIN_PASS:-AdminPass123!}
AUTO_INSTALL=${AUTO_INSTALL:-0}

if [ ! -d "$MOODLE_DIR" ] || [ -z "$(ls -A $MOODLE_DIR)" ]; then
  echo "Downloading Moodle..."
  apt-get update -y >/dev/null
  apt-get install -y wget tar unzip git rsync default-mysql-client >/dev/null
  if wget -O /tmp/moodle.tgz "$MOODLE_DOWNLOAD_URL"; then
    rm -rf "$MOODLE_DIR"/* || true
    tar -xzf /tmp/moodle.tgz -C /tmp
    mv /tmp/moodle/* "$MOODLE_DIR/"
  else
    echo "Download failed (404). Falling back to git clone of Moodle repository..."
    apt-get update -y >/dev/null
    apt-get install -y git >/dev/null
    rm -rf "$MOODLE_DIR"/* || true
    git clone --depth 1 https://github.com/moodle/moodle.git "$MOODLE_DIR"
  fi
  chown -R www-data:www-data "$MOODLE_DIR"
  chmod -R u+rw "$MOODLE_DIR"
  echo "Moodle downloaded to $MOODLE_DIR"
else
  echo "Moodle already present in $MOODLE_DIR"
fi

# Copy local plugins (if mounted) into Moodle structure.
if [ -d /mnt/moodle-plugins ]; then
  echo "Copying plugins from /mnt/moodle-plugins into Moodle..."
  set -x
  rsync -a --exclude='.git' /mnt/moodle-plugins/ "$MOODLE_DIR/"
  set +x
  chown -R www-data:www-data "$MOODLE_DIR"
fi

# Ensure moodledata exists and has correct permissions
mkdir -p "$MOODLEDATA_DIR"
chown -R www-data:www-data "$MOODLEDATA_DIR"
chmod -R 0770 "$MOODLEDATA_DIR"

if [ ! -f "$MOODLE_DIR/config.php" ]; then
  if [ "$AUTO_INSTALL" = "1" ]; then
    echo "AUTO_INSTALL enabled — waiting for DB at $DB_HOST..."
    set +e
    until mysql -h"$DB_HOST" -u"$DB_USER" -p"$DB_PASS" --ssl=0 -e "SELECT 1" >/dev/null 2>&1; do
      sleep 2
    done
    set -e

    echo "Running non-interactive Moodle CLI installer..."
    php "$MOODLE_DIR/admin/cli/install.php" \
      --wwwroot="$MOODLE_WWWROOT" \
      --dataroot="$MOODLEDATA_DIR" \
      --dbtype=mariadb \
      --dbhost="$DB_HOST" \
      --dbname="$DB_NAME" \
      --dbuser="$DB_USER" \
      --dbpass="$DB_PASS" \
      --fullname="$MOODLE_SITE_FULLNAME" \
      --shortname="$MOODLE_SITE_SHORTNAME" \
      --adminuser="$MOODLE_ADMIN_USER" \
      --adminpass="$MOODLE_ADMIN_PASS" \
      --adminemail="admin@example.com" \
      --agree-license --non-interactive --allow-unstable

    chown -R www-data:www-data "$MOODLE_DIR" "$MOODLEDATA_DIR"
    echo "CLI install finished."
  else
    echo
    echo "============================================"
    echo "Moodle placed at $MOODLE_DIR"
    echo "Start the containers and open $MOODLE_WWWROOT to run the web installer."
    echo "DB settings (example): host=$DB_HOST, name=$DB_NAME, user=$DB_USER, pass=$DB_PASS"
    echo "To enable automatic CLI install set AUTO_INSTALL=1 in the container environment."
    echo "============================================"
  fi
fi

# Start Apache in foreground
exec apache2-foreground
