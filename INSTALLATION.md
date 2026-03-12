# Kwezi Learn Platform - Installation & Deployment Guide

## System Overview

Kwezi Learn Platform is a custom Moodle-based subscription learning platform with:

- Teacher subscription & approval system
- Student monthly subscriptions by category
- Proctored quiz system
- Real-time video conferencing (Jitsi integration)
- Automated payment & teacher payout system
- Modern SaaS-style UI

---

## System Requirements

### Server Requirements

- **OS**: Ubuntu 20.04 LTS or later
- **Web Server**: Nginx 1.18+
- **PHP**: 8.0+ with extensions:
  - php-fpm
  - php-mysql
  - php-xml
  - php-mbstring
  - php-curl
  - php-zip
  - php-gd
  - php-intl
  - php-soap
  - php-json
- **Database**: MySQL 8.0+ or MariaDB 10.5+
- **Cache**: Redis 6.0+
- **Memory**: Minimum 4GB RAM (8GB+ recommended)
- **Storage**: Minimum 50GB SSD

### Optional Services

- Jitsi Meet Server (for self-hosted video conferencing)
- CDN for media files
- SSL Certificate (Let's Encrypt recommended)

---

## Installation Steps

### 1. Install Moodle Base System

```bash
# Download Moodle
cd /var/www
git clone -b MOODLE_311_STABLE git://git.moodle.org/moodle.git
cd moodle

# Set permissions
sudo chown -R www-data:www-data /var/www/moodle
sudo chmod -R 755 /var/www/moodle

# Create data directory
sudo mkdir /var/moodledata
sudo chown -R www-data:www-data /var/moodledata
sudo chmod -R 770 /var/moodledata
```

### 2. Install Kwezi Platform Plugins

```bash
# Copy Kwezi plugins to Moodle directory
cd /var/www/moodle

# Core plugin
cp -r /path/to/kwezi/local/kwezi_core local/

# Enrollment plugin
cp -r /path/to/kwezi/enrol/kwezi_subscription enrol/

# Payment plugin
cp -r /path/to/kwezi/payment/kwezi payment/

# Proctored quiz module
cp -r /path/to/kwezi/mod/kwezi_proctorquiz mod/

# Live video plugin
cp -r /path/to/kwezi/local/kwezi_live local/

# Teacher application plugin
cp -r /path/to/kwezi/local/kwezi_teacher local/

# Custom theme
cp -r /path/to/kwezi/theme/kwezi_modern theme/

# Dashboard blocks
cp -r /path/to/kwezi/blocks/kwezi_student_dashboard blocks/
cp -r /path/to/kwezi/blocks/kwezi_teacher_dashboard blocks/
cp -r /path/to/kwezi/blocks/kwezi_admin_dashboard blocks/

# Set permissions
sudo chown -R www-data:www-data /var/www/moodle
```

### 3. Configure Database

```bash
# Create database
mysql -u root -p

CREATE DATABASE moodle DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'moodleuser'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON moodle.* TO 'moodleuser'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### 4. Configure Moodle

Create `/var/www/moodle/config.php`:

```php
<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();

$CFG->dbtype    = 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'localhost';
$CFG->dbname    = 'moodle';
$CFG->dbuser    = 'moodleuser';
$CFG->dbpass    = 'your_secure_password';
$CFG->prefix    = 'mdl_';
$CFG->dboptions = array(
    'dbpersist' => false,
    'dbsocket'  => false,
    'dbport'    => '',
    'dbcollation' => 'utf8mb4_unicode_ci',
);

$CFG->wwwroot   = 'https://yourdomain.com';
$CFG->dataroot  = '/var/moodledata';
$CFG->directorypermissions = 02777;
$CFG->admin = 'admin';

// Session handling - use Redis
$CFG->session_handler_class = '\core\session\redis';
$CFG->session_redis_host = '127.0.0.1';
$CFG->session_redis_port = 6379;
$CFG->session_redis_database = 0;
$CFG->session_redis_prefix = 'mdl_';

// Caching - use Redis
$CFG->cachedir = '/var/moodledata/cache';

require_once(__DIR__ . '/lib/setup.php');
```

### 5. Install Redis

```bash
sudo apt install redis-server
sudo systemctl enable redis-server
sudo systemctl start redis-server
```

### 6. Configure Nginx

Create `/etc/nginx/sites-available/moodle`:

```nginx
server {
    listen 80;
    server_name yourdomain.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name yourdomain.com;

    root /var/www/moodle;
    index index.php index.html index.htm;

    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;

    client_max_body_size 100M;

    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    location ~ [^/]\.php(/|$) {
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param PATH_INFO $fastcgi_path_info;
    }

    location /dataroot/ {
        internal;
        alias /var/moodledata/;
    }

    location ~ /\.ht {
        deny all;
    }
}
```

Enable the site:

```bash
sudo ln -s /etc/nginx/sites-available/moodle /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

### 7. Complete Moodle Installation

Visit `https://yourdomain.com` and follow the web installer.

### 8. Install Kwezi Plugins via Web Interface

1. Login as admin
2. Go to **Site Administration** → **Notifications**
3. Click **Upgrade Moodle database now**
4. All Kwezi plugins will be installed

### 9. Configure Kwezi Platform

#### Enable Custom Theme

1. Go to **Site Administration** → **Appearance** → **Themes** → **Theme selector**
2. Select **Kwezi Modern** as the default theme

#### Enable Enrollment Plugin

1. Go to **Site Administration** → **Plugins** → **Enrolments** → **Manage enrol plugins**
2. Enable **Kwezi Subscription** enrollment

#### Configure Payment Gateway

1. Go to **Site Administration** → **Plugins** → **Payment gateways**
2. Configure **Kwezi Payment Gateway**
3. Add Stripe API keys:
   - Publishable Key
   - Secret Key
4. Add PayPal credentials (optional)

#### Configure Jitsi Integration

1. Go to **Site Administration** → **Plugins** → **Local plugins** → **Kwezi Live**
2. Set Jitsi domain (default: `meet.jit.si` or your self-hosted domain)
3. Optional: Add Jitsi JWT credentials for secure rooms

#### Enable Scheduled Tasks

1. Go to **Site Administration** → **Server** → **Scheduled tasks**
2. Verify all Kwezi tasks are enabled:
   - Expire subscriptions (every 6 hours)
   - Sync enrollments (every 4 hours)
   - Calculate teacher earnings (daily at 2 AM)
   - Cleanup old sessions (daily at 3 AM)
   - Cleanup proctoring data (monthly)
   - Update teacher ratings (daily at 1 AM)
   - Send renewal reminders (daily at 9 AM)

#### Configure Cron

```bash
sudo crontab -e -u www-data
```

Add:

```
*/5 * * * * /usr/bin/php /var/www/moodle/admin/cli/cron.php >/dev/null
```

---

## Post-Installation Configuration

### 1. Create Subscription Plans

1. Go to **Site Administration** → **Courses** → **Manage categories**
2. Create course categories (e.g., Mathematics, Science, Languages)
3. For each category, create subscription plans:
   - Navigate to category
   - Add subscription plan with pricing

### 2. Configure Teacher Roles

1. Go to **Site Administration** → **Users** → **Permissions** → **Define roles**
2. Verify **Teacher** role has appropriate permissions
3. Teachers must apply via the Teacher Application form

### 3. Set Up Payment Webhooks

Configure webhook URLs in your payment gateway:

**Stripe**:

- URL: `https://yourdomain.com/payment/gateway/kwezi/webhook.php?gateway=stripe`
- Events: `charge.succeeded`, `charge.failed`, `subscription.updated`

**PayPal**:

- URL: `https://yourdomain.com/payment/gateway/kwezi/webhook.php?gateway=paypal`

---

## Security Hardening

### 1. SSL/TLS Configuration

```bash
# Install Certbot
sudo apt install certbot python3-certbot-nginx

# Get SSL certificate
sudo certbot --nginx -d yourdomain.com

# Auto-renewal
sudo systemctl enable certbot.timer
```

### 2. Firewall Configuration

```bash
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw enable
```

### 3. PHP Security Settings

Edit `/etc/php/8.0/fpm/php.ini`:

```ini
expose_php = Off
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
post_max_size = 100M
upload_max_filesize = 100M
```

### 4. Database Security

```sql
-- Remove anonymous users
DELETE FROM mysql.user WHERE User='';

-- Disable remote root login
DELETE FROM mysql.user WHERE User='root' AND Host NOT IN ('localhost', '127.0.0.1', '::1');

FLUSH PRIVILEGES;
```

---

## Backup Strategy

### Automated Daily Backups

Create `/usr/local/bin/moodle-backup.sh`:

```bash
#!/bin/bash

BACKUP_DIR="/var/backups/moodle"
DATE=$(date +%Y%m%d_%H%M%S)
MOODLE_DIR="/var/www/moodle"
DATA_DIR="/var/moodledata"

mkdir -p $BACKUP_DIR

# Backup database
mysqldump -u moodleuser -p'your_password' moodle | gzip > $BACKUP_DIR/moodle_db_$DATE.sql.gz

# Backup moodledata
tar -czf $BACKUP_DIR/moodledata_$DATE.tar.gz $DATA_DIR

# Keep only last 7 days
find $BACKUP_DIR -name "*.gz" -mtime +7 -delete

echo "Backup completed: $DATE"
```

Make executable and schedule:

```bash
sudo chmod +x /usr/local/bin/moodle-backup.sh
sudo crontab -e
```

Add:

```
0 2 * * * /usr/local/bin/moodle-backup.sh >> /var/log/moodle-backup.log 2>&1
```

---

## Monitoring & Maintenance

### 1. Log Files

- Moodle logs: `/var/moodledata/`
- Nginx logs: `/var/log/nginx/`
- PHP-FPM logs: `/var/log/php8.0-fpm.log`

### 2. Performance Monitoring

- Use Moodle's built-in performance info
- Monitor Redis: `redis-cli info stats`
- Monitor MySQL: `mysqladmin -u root -p status`

### 3. Regular Maintenance Tasks

- Review error logs weekly
- Update Moodle monthly (security patches)
- Review and optimize database monthly
- Test backups monthly

---

## Troubleshooting

### Issue: Sessions not working

**Solution**: Verify Redis is running and accessible

```bash
sudo systemctl status redis-server
redis-cli ping
```

### Issue: Upload size limit

**Solution**: Check PHP, Nginx, and Moodle settings

```bash
# PHP
grep upload_max_filesize /etc/php/8.0/fpm/php.ini

# Nginx
grep client_max_body_size /etc/nginx/sites-available/moodle
```

### Issue: Slow performance

**Solution**:

1. Enable Moodle caching
2. Optimize MySQL
3. Use CDN for static files
4. Enable OPcache

---

## Scaling Considerations

For production environments with high traffic:

1. **Load Balancing**: Use multiple app servers behind Nginx load balancer
2. **Database Replication**: MySQL master-slave setup
3. **Redis Cluster**: For session and cache distribution
4. **CDN**: CloudFlare or similar for static assets
5. **File Storage**: Use S3 or similar for moodledata
6. **Jitsi Scaling**: Deploy dedicated Jitsi cluster

---

## Support & Documentation

- Moodle Documentation: https://docs.moodle.org
- Jitsi Documentation: https://jitsi.github.io/handbook/
- Stripe API: https://stripe.com/docs/api
- PayPal API: https://developer.paypal.com/docs/api

---

## License

Kwezi Learn Platform
Copyright © 2026 Kwezi Learn Platform
Licensed under GNU GPL v3 or later
