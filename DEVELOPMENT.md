# Kwezi Learn Platform - Developer Guide

## Development Setup

### Docker Development Environment (required)

This project uses Docker for all development and testing. Do not run PHP, Composer, or database services on the host — use the provided containers to ensure a reproducible environment.

#### Requirements

- Docker Engine (20.10+) and Docker Compose v2 or compatible
- Make (optional, used for convenience targets)

#### Quick start

```bash
# Copy environment template
cp .env.example .env

# Build and start containers (web + db)
make up

# Follow logs
make logs

# Enter web container shell
make shell

# To stop containers
make down
```

Notes:

- The web container mounts `./moodle` and `./moodledata` and copies plugins from `./moodle-plugins` on startup.
- `AUTO_INSTALL=1` in the example env triggers a non-interactive Moodle CLI install inside the container.
- Use the `Makefile` commands to run Composer, run the installer, and access the container — avoid running tools on the host.

---

## Plugin Development Guide

### Plugin Structure

Each Moodle plugin follows a standard structure:

```
plugin_name/
├── version.php          # Plugin metadata
├── lib.php             # Main library functions
├── lang/              # Language strings
│   └── en/
│       └── plugin_name.php
├── db/
│   ├── install.xml    # Database schema
│   ├── access.php     # Capabilities
│   ├── upgrade.php    # Database upgrades
│   └── tasks.php      # Scheduled tasks
├── classes/           # Class files
│   ├── task/         # Scheduled task classes
│   ├── form/         # Form classes
│   └── output/       # Renderers
└── amd/              # JavaScript (AMD modules)
    └── src/
```

### Creating a New Local Plugin

```php
<?php
// local/your_plugin/version.php
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_your_plugin';
$plugin->version = 2026030200;
$plugin->requires = 2021051700;
$plugin->maturity = MATURITY_STABLE;
$plugin->release = 'v1.0.0';
```

### Database Schema Definition

Use Moodle's XMLDB format:

```xml
<?xml version="1.0" encoding="UTF-8" ?>
<XMLDB PATH="local/your_plugin/db" VERSION="2026030200">
  <TABLES>
    <TABLE NAME="your_table" COMMENT="Table description">
      <FIELDS>
        <FIELD NAME="id" TYPE="int" LENGTH="10" NOTNULL="true" SEQUENCE="true"/>
        <FIELD NAME="name" TYPE="char" LENGTH="255" NOTNULL="true" SEQUENCE="false"/>
        <FIELD NAME="created_at" TYPE="int" LENGTH="10" NOTNULL="true" SEQUENCE="false"/>
      </FIELDS>
      <KEYS>
        <KEY NAME="primary" TYPE="primary" FIELDS="id"/>
      </KEYS>
    </TABLE>
  </TABLES>
</XMLDB>
```

### Creating Scheduled Tasks

```php
<?php
namespace local_your_plugin\task;

class your_task extends \core\task\scheduled_task {

    public function get_name() {
        return get_string('taskname', 'local_your_plugin');
    }

    public function execute() {
        mtrace('Starting task...');
        // Your task logic here
        mtrace('Task completed');
    }
}
```

Register in `db/tasks.php`:

```php
<?php
$tasks = array(
    array(
        'classname' => 'local_your_plugin\task\your_task',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '*/6',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*'
    )
);
```

---

## API Reference

### Core Functions

#### Subscription Management

```php
/**
 * Check if user has active subscription for category
 */
kwezi_has_active_subscription($userid, $categoryid): bool

/**
 * Get user's active subscriptions
 */
kwezi_get_user_subscriptions($userid): array

/**
 * Get subscription plans for category
 */
kwezi_get_category_plans($categoryid): array
```

#### Teacher Management

```php
/**
 * Check if user is approved teacher
 */
kwezi_is_approved_teacher($userid): bool

/**
 * Get teacher profile
 */
kwezi_get_teacher_profile($userid): object|false

/**
 * Submit teacher application
 */
kwezi_submit_teacher_application($userid, $qualifications, $resumepath): int

/**
 * Approve teacher application
 */
kwezi_approve_teacher_application($applicationid, $reviewerid, $hourlyrate, $bio, $subjects): bool
```

#### Live Sessions

```php
/**
 * Create a new live class session
 */
kwezi_create_live_session($teacherid, $courseid, $starttime, $durationminutes): int

/**
 * Start a live session
 */
kwezi_start_session($sessionid): bool

/**
 * End a live session
 */
kwezi_end_session($sessionid): bool

/**
 * Record student attendance
 */
kwezi_record_attendance($sessionid, $userid, $action): bool
```

#### Proctoring System

```php
/**
 * Create proctoring session for quiz attempt
 */
kwezi_create_proctor_session($quizid, $attemptid, $userid): int

/**
 * Log a proctoring violation
 */
kwezi_log_violation($proctorattemptid, $violationtype, $severity, $description, $snapshotpath): bool

/**
 * Get proctoring report for attempt
 */
kwezi_get_proctoring_report($attemptid): object|false
```

#### Earnings Calculation

```php
/**
 * Calculate teacher earnings for a session
 */
kwezi_calculate_session_earnings($sessionid): float

/**
 * Create or update teacher earning record
 */
kwezi_record_teacher_earning($sessionid): bool
```

---

## JavaScript API

### Proctoring Monitor

```javascript
require(["mod_kwezi_proctorquiz/proctor_monitor"], function (ProctorMonitor) {
  // Initialize proctoring
  ProctorMonitor.init(proctorattemptid);
});
```

### Custom Events

```javascript
// Listen for subscription status changes
$(document).on("kwezi:subscription:updated", function (event, data) {
  console.log("Subscription updated:", data);
});

// Trigger custom event
$(document).trigger("kwezi:session:started", {
  sessionId: 123,
  roomId: "kwezi_course1_1234567890_abcdef12",
});
```

---

## Testing

### PHPUnit Tests

Create tests in `tests/` directory:

```php
<?php
namespace local_kwezi_core;

defined('MOODLE_INTERNAL') || die();

class subscription_test extends \advanced_testcase {

    public function test_has_active_subscription() {
        $this->resetAfterTest();

        // Create test user
        $user = $this->getDataGenerator()->create_user();

        // Create test category
        $category = $this->getDataGenerator()->create_category();

        // Test function
        $result = kwezi_has_active_subscription($user->id, $category->id);
        $this->assertFalse($result);
    }
}
```

Run tests:

```bash
php admin/tool/phpunit/cli/init.php
vendor/bin/phpunit local/kwezi_core/tests/
```

### Behat Tests

Create scenarios in `tests/behat/`:

```gherkin
@local @local_kwezi_core
Feature: Student subscription
  In order to access courses
  As a student
  I need to subscribe to a category

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email |
      | student1 | Student | One | student1@example.com |
    And the following "categories" exist:
      | name | idnumber |
      | Mathematics | MATH |

  Scenario: Subscribe to category
    Given I log in as "student1"
    When I navigate to subscription page for "Mathematics"
    And I select "Monthly Plan" subscription
    And I complete payment
    Then I should see "Subscription activated"
```

---

## Code Style Guidelines

### PHP Code Style

Follow Moodle coding standards:

```php
<?php
// Always use PHP opening tag
// No closing tag at end of file

defined('MOODLE_INTERNAL') || die();

/**
 * Function documentation
 *
 * @param int $userid User ID
 * @param int $categoryid Category ID
 * @return bool Success
 */
function kwezi_example_function($userid, $categoryid) {
    global $DB;

    // Use 4 spaces for indentation
    if ($userid > 0) {
        $record = $DB->get_record('table', ['id' => $userid]);
        return !empty($record);
    }

    return false;
}
```

### JavaScript Code Style

Use AMD modules:

```javascript
define(["jquery", "core/ajax"], function ($, Ajax) {
  "use strict";

  return {
    init: function (config) {
      // Your code here
    },
  };
});
```

### CSS Code Style

Use BEM naming convention:

```css
.kwezi-dashboard {
}
.kwezi-dashboard__header {
}
.kwezi-dashboard__header--active {
}
```

---

## Database Access Patterns

### Safe Queries

Always use parameterized queries:

```php
// Good
$user = $DB->get_record('user', ['id' => $userid]);

// Good
$users = $DB->get_records_sql(
    "SELECT * FROM {user} WHERE id > :minid",
    ['minid' => 100]
);

// Bad - SQL injection risk
$users = $DB->get_records_sql("SELECT * FROM {user} WHERE id > $userid");
```

### Transactions

Use transactions for atomic operations:

```php
try {
    $DB->start_delegated_transaction();

    // Multiple database operations
    $DB->insert_record('table1', $data1);
    $DB->update_record('table2', $data2);

    $DB->commit_delegated_transaction();
} catch (Exception $e) {
    $DB->rollback_delegated_transaction($e);
}
```

---

## Performance Best Practices

### Caching

```php
// Use Moodle's cache API
$cache = cache::make('local_kwezi_core', 'subscriptions');

// Get from cache
$data = $cache->get($key);

// Set cache
$cache->set($key, $data);
```

### Bulk Operations

```php
// Good - single query
$DB->insert_records('table', $records_array);

// Bad - multiple queries
foreach ($records as $record) {
    $DB->insert_record('table', $record);
}
```

### Database Indexes

Ensure proper indexes on frequently queried columns:

```xml
<INDEXES>
    <INDEX NAME="user_id" UNIQUE="false" FIELDS="user_id"/>
    <INDEX NAME="status_date" UNIQUE="false" FIELDS="status,created_at"/>
</INDEXES>
```

---

## Security Guidelines

### Input Validation

```php
// Validate user input
$userid = required_param('userid', PARAM_INT);
$email = required_param('email', PARAM_EMAIL);
$text = required_param('text', PARAM_TEXT);

// Clean text for output
echo format_text($text, FORMAT_HTML);
```

### Capabilities

Check user permissions:

```php
require_capability('local/kwezi_core:manage', $context);

if (has_capability('local/kwezi_teacher:apply', $context)) {
    // Show teacher application form
}
```

### File Uploads

```php
// Validate file uploads
$fs = get_file_storage();
$fileinfo = array(
    'contextid' => $context->id,
    'component' => 'local_kwezi_teacher',
    'filearea'  => 'resume',
    'itemid'    => $userid,
    'filepath'  => '/',
    'filename'  => $filename
);

$file = $fs->create_file_from_pathname($fileinfo, $tempfile);
```

---

## Debugging

### Enable Debugging

In `config.php`:

```php
$CFG->debug = (E_ALL | E_STRICT);
$CFG->debugdisplay = 1;
```

### Debug Functions

```php
// Output to debug log
debugging('Debug message', DEBUG_DEVELOPER);

// Dump variable
mtrace(print_r($variable, true));
```

### Query Debugging

```php
// Enable SQL logging
$CFG->debug = DEBUG_DEVELOPER;
$CFG->debugsqltrace = true;
```

---

## Contribution Workflow

1. **Fork and Clone**

   ```bash
   git clone https://github.com/yourusername/kwezi-learn.git
   cd kwezi-learn
   git remote add upstream https://github.com/original/kwezi-learn.git
   ```

2. **Create Feature Branch**

   ```bash
   git checkout -b feature/your-feature-name
   ```

3. **Make Changes**
   - Write code following style guidelines
   - Add tests for new functionality
   - Update documentation

4. **Test Changes**

   ```bash
   php admin/tool/phpunit/cli/util.php --run
   ```

5. **Commit**

   ```bash
   git add .
   git commit -m "Add feature: description"
   ```

6. **Push and Create PR**
   ```bash
   git push origin feature/your-feature-name
   ```

---

## Release Process

1. Update version numbers in all `version.php` files
2. Update CHANGELOG.md
3. Run full test suite
4. Create git tag: `git tag -a v1.0.0 -m "Release 1.0.0"`
5. Push tag: `git push origin v1.0.0`
6. Create GitHub release with changelog

---

## Useful Resources

- [Moodle Developer Documentation](https://docs.moodle.org/dev/)
- [Moodle Coding Style](https://docs.moodle.org/dev/Coding_style)
- [Moodle Database API](https://docs.moodle.org/dev/Data_manipulation_API)
- [Moodle Forms API](https://docs.moodle.org/dev/Form_API)
- [AMD Module Development](https://docs.moodle.org/dev/Javascript_Modules)

---

**Happy Coding! 🚀**
