# Configuration Example for Kwezi Learn Platform

## Environment Variables

Create a `.env` file (not included in version control):

```bash
# Database Configuration
DB_TYPE=mysqli
DB_HOST=localhost
DB_NAME=moodle
DB_USER=moodleuser
DB_PASS=your_secure_password_here
DB_PREFIX=mdl_

# Site Configuration
SITE_URL=https://yourdomain.com
SITE_NAME=Kwezi Learn Platform
SITE_SHORT_NAME=Kwezi

# Redis Configuration
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PREFIX=mdl_

# Email Configuration
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=noreply@yourdomain.com
SMTP_PASS=your_email_password
SMTP_SECURE=tls

# Payment Gateway - Stripe
STRIPE_PUBLISHABLE_KEY=pk_live_your_key_here
STRIPE_SECRET_KEY=sk_live_your_key_here
STRIPE_WEBHOOK_SECRET=whsec_your_secret_here

# Payment Gateway - PayPal
PAYPAL_CLIENT_ID=your_client_id_here
PAYPAL_SECRET=your_secret_here
PAYPAL_MODE=live  # or 'sandbox' for testing

# Jitsi Configuration
JITSI_DOMAIN=meet.jit.si  # or your self-hosted domain
JITSI_APP_ID=your_app_id  # Optional for JWT
JITSI_APP_SECRET=your_app_secret  # Optional for JWT

# File Storage (optional - for S3)
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
AWS_BUCKET=kwezi-files
AWS_REGION=us-east-1

# CDN Configuration (optional)
CDN_URL=https://cdn.yourdomain.com

# Security
SESSION_TIMEOUT=7200  # 2 hours in seconds
PASSWORD_MIN_LENGTH=8
REQUIRE_STRONG_PASSWORD=true

# Performance
MAX_UPLOAD_SIZE=100M
MAX_EXECUTION_TIME=300
MEMORY_LIMIT=256M

# Debugging (disable in production)
DEBUG_MODE=false
DEBUG_DISPLAY=false
DEBUG_SQL=false
```

---

## Moodle config.php Template

```php
<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();

// Database Configuration
$CFG->dbtype    = getenv('DB_TYPE') ?: 'mysqli';
$CFG->dblibrary = 'native';
$CFG->dbhost    = getenv('DB_HOST') ?: 'localhost';
$CFG->dbname    = getenv('DB_NAME') ?: 'moodle';
$CFG->dbuser    = getenv('DB_USER') ?: 'moodleuser';
$CFG->dbpass    = getenv('DB_PASS') ?: '';
$CFG->prefix    = getenv('DB_PREFIX') ?: 'mdl_';

$CFG->dboptions = array(
    'dbpersist' => false,
    'dbsocket'  => false,
    'dbport'    => '',
    'dbcollation' => 'utf8mb4_unicode_ci',
);

// Site Configuration
$CFG->wwwroot   = getenv('SITE_URL') ?: 'http://localhost';
$CFG->dataroot  = getenv('DATA_ROOT') ?: '/var/moodledata';
$CFG->directorypermissions = 02777;
$CFG->admin = 'admin';

// Redis Session Configuration
$CFG->session_handler_class = '\core\session\redis';
$CFG->session_redis_host = getenv('REDIS_HOST') ?: '127.0.0.1';
$CFG->session_redis_port = getenv('REDIS_PORT') ?: 6379;
$CFG->session_redis_database = getenv('REDIS_DB') ?: 0;
$CFG->session_redis_prefix = getenv('REDIS_PREFIX') ?: 'mdl_';
$CFG->session_redis_acquire_lock_timeout = 120;
$CFG->session_redis_lock_expire = 7200;

// Caching Configuration
$CFG->cachedir = $CFG->dataroot . '/cache';

// Performance Settings
$CFG->maxbytes = 104857600; // 100MB
$CFG->enablecompletion = true;
$CFG->enableavailability = true;

// Security Settings
$CFG->passwordpolicy = true;
$CFG->minpasswordlength = 8;
$CFG->minpassworddigits = 1;
$CFG->minpasswordlower = 1;
$CFG->minpasswordupper = 1;
$CFG->minpasswordnonalphanum = 1;
$CFG->maxconsecutiveidentchars = 0;

// Email Settings
$CFG->smtphosts = getenv('SMTP_HOST');
$CFG->smtpsecure = getenv('SMTP_SECURE') ?: 'tls';
$CFG->smtpuser = getenv('SMTP_USER');
$CFG->smtppass = getenv('SMTP_PASS');
$CFG->smtpmaxbulk = 50;
$CFG->noreplyaddress = getenv('SMTP_USER');

// Debug Settings (only enable in development)
if (getenv('DEBUG_MODE') === 'true') {
    $CFG->debug = (E_ALL | E_STRICT);
    $CFG->debugdisplay = (getenv('DEBUG_DISPLAY') === 'true') ? 1 : 0;
    $CFG->debugsqltrace = (getenv('DEBUG_SQL') === 'true') ? true : false;
} else {
    $CFG->debug = 0;
    $CFG->debugdisplay = 0;
}

// Forced Settings
$CFG->forced_plugin_settings = [
    // Stripe Payment Settings
    'paygw_kwezi' => [
        'stripe_publishable_key' => getenv('STRIPE_PUBLISHABLE_KEY'),
        'stripe_secret_key' => getenv('STRIPE_SECRET_KEY'),
        'stripe_webhook_secret' => getenv('STRIPE_WEBHOOK_SECRET'),
        'paypal_client_id' => getenv('PAYPAL_CLIENT_ID'),
        'paypal_secret' => getenv('PAYPAL_SECRET'),
        'paypal_mode' => getenv('PAYPAL_MODE') ?: 'live',
    ],

    // Jitsi Settings
    'local_kwezi_live' => [
        'jitsi_domain' => getenv('JITSI_DOMAIN') ?: 'meet.jit.si',
        'jitsi_app_id' => getenv('JITSI_APP_ID'),
        'jitsi_app_secret' => getenv('JITSI_APP_SECRET'),
    ],
];

// Performance - OpCache Settings (in php.ini)
/*
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.revalidate_freq=60
opcache.fast_shutdown=1
opcache.enable_cli=1
*/

require_once(__DIR__ . '/lib/setup.php');
```

---

## Nginx Configuration Template

```nginx
# /etc/nginx/sites-available/kwezi-learn

# Rate limiting
limit_req_zone $binary_remote_addr zone=loginlimit:10m rate=5r/m;
limit_req_zone $binary_remote_addr zone=apilimit:10m rate=60r/m;

# Redirect HTTP to HTTPS
server {
    listen 80;
    listen [::]:80;
    server_name yourdomain.com www.yourdomain.com;

    # Let's Encrypt validation
    location /.well-known/acme-challenge/ {
        root /var/www/letsencrypt;
    }

    location / {
        return 301 https://$server_name$request_uri;
    }
}

# HTTPS Server
server {
    listen 443 ssl http2;
    listen [::]:443 ssl http2;
    server_name yourdomain.com www.yourdomain.com;

    root /var/www/moodle;
    index index.php index.html index.htm;

    # SSL Configuration
    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;
    ssl_session_timeout 1d;
    ssl_session_cache shared:SSL:50m;
    ssl_session_tickets off;

    # Modern SSL Configuration
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers 'ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384';
    ssl_prefer_server_ciphers off;

    # HSTS
    add_header Strict-Transport-Security "max-age=31536000; includeSubDomains" always;

    # Security Headers
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header X-XSS-Protection "1; mode=block" always;
    add_header Referrer-Policy "no-referrer-when-downgrade" always;

    # File Upload Size
    client_max_body_size 100M;
    client_body_buffer_size 128k;

    # Timeouts
    client_body_timeout 60s;
    client_header_timeout 60s;
    keepalive_timeout 75s;
    send_timeout 60s;

    # Logging
    access_log /var/log/nginx/kwezi-access.log combined;
    error_log /var/log/nginx/kwezi-error.log warn;

    # Main Location
    location / {
        try_files $uri $uri/ /index.php?$args;
    }

    # PHP-FPM
    location ~ [^/]\.php(/|$) {
        fastcgi_split_path_info ^(.+\.php)(/.+)$;
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_param PATH_INFO $fastcgi_path_info;

        # Timeouts
        fastcgi_connect_timeout 300s;
        fastcgi_send_timeout 300s;
        fastcgi_read_timeout 300s;

        # Buffers
        fastcgi_buffer_size 128k;
        fastcgi_buffers 256 16k;
        fastcgi_busy_buffers_size 256k;
        fastcgi_temp_file_write_size 256k;
    }

    # Rate Limiting for Login
    location ~ /login/ {
        limit_req zone=loginlimit burst=5 nodelay;
        try_files $uri $uri/ /index.php?$args;
    }

    # Protect Moodle Data Directory
    location /dataroot/ {
        internal;
        alias /var/moodledata/;
    }

    # Deny Access to Hidden Files
    location ~ /\. {
        deny all;
    }

    # Static Files Caching
    location ~* \.(jpg|jpeg|png|gif|ico|css|js|svg|woff|woff2|ttf|eot)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
        access_log off;
    }

    # Deny Access to Sensitive Files
    location ~ /(config\.php|\.git|composer\.json|package\.json) {
        deny all;
    }
}
```

---

## PHP-FPM Configuration

```ini
; /etc/php/8.0/fpm/pool.d/kwezi.conf

[kwezi]
user = www-data
group = www-data
listen = /var/run/php/php8.0-fpm-kwezi.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 20
pm.max_requests = 500

; PHP Configuration
php_admin_value[error_log] = /var/log/php-fpm/kwezi-error.log
php_admin_flag[log_errors] = on
php_admin_value[memory_limit] = 256M
php_admin_value[upload_max_filesize] = 100M
php_admin_value[post_max_size] = 100M
php_admin_value[max_execution_time] = 300
php_admin_value[max_input_time] = 300
```

---

## MySQL Configuration

```ini
# /etc/mysql/mysql.conf.d/kwezi.cnf

[mysqld]
# Performance
max_connections = 200
max_allowed_packet = 64M
thread_cache_size = 8
query_cache_size = 64M
query_cache_limit = 2M

# InnoDB Settings
innodb_buffer_pool_size = 2G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
innodb_flush_method = O_DIRECT

# Character Set
character-set-server = utf8mb4
collation-server = utf8mb4_unicode_ci

# Logging
slow_query_log = 1
slow_query_log_file = /var/log/mysql/slow-query.log
long_query_time = 2
```

---

## Redis Configuration

```conf
# /etc/redis/redis.conf

bind 127.0.0.1
port 6379
timeout 0
tcp-keepalive 300

# Memory
maxmemory 1gb
maxmemory-policy allkeys-lru

# Persistence
save 900 1
save 300 10
save 60 10000

# Logging
loglevel notice
logfile /var/log/redis/redis-server.log

# Security
requirepass your_redis_password_here
```

---

## Systemd Service for Cron

```ini
# /etc/systemd/system/moodle-cron.service

[Unit]
Description=Moodle Cron Service
After=network.target mysql.service redis.service

[Service]
Type=oneshot
User=www-data
ExecStart=/usr/bin/php /var/www/moodle/admin/cli/cron.php
StandardOutput=journal
StandardError=journal
```

```ini
# /etc/systemd/system/moodle-cron.timer

[Unit]
Description=Moodle Cron Timer
Requires=moodle-cron.service

[Timer]
OnBootSec=5min
OnUnitActiveSec=5min
AccuracySec=1min

[Install]
WantedBy=timers.target
```

Enable and start:

```bash
sudo systemctl enable moodle-cron.timer
sudo systemctl start moodle-cron.timer
```

---

## Docker Configuration (Optional)

```yaml
# docker-compose.yml

version: "3.8"

services:
  web:
    image: nginx:latest
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./moodle:/var/www/moodle
      - ./nginx.conf:/etc/nginx/conf.d/default.conf
      - ./certs:/etc/nginx/certs
    depends_on:
      - php
      - mysql
      - redis

  php:
    image: php:8.0-fpm
    volumes:
      - ./moodle:/var/www/moodle
      - ./moodledata:/var/moodledata
    depends_on:
      - mysql
      - redis

  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASS}
      MYSQL_DATABASE: ${DB_NAME}
      MYSQL_USER: ${DB_USER}
      MYSQL_PASSWORD: ${DB_PASS}
    volumes:
      - mysql_data:/var/lib/mysql

  redis:
    image: redis:6-alpine
    command: redis-server --requirepass ${REDIS_PASS}
    volumes:
      - redis_data:/data

volumes:
  mysql_data:
  redis_data:
```

---

**Note**: Remember to replace all placeholder values with your actual configuration before deployment.
