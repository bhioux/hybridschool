<?php
/**
 * Task definitions for Kwezi Core
 *
 * @package    local_kwezi_core
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$tasks = array(
    array(
        'classname' => 'local_kwezi_core\task\expire_subscriptions',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '*/6',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*'
    ),
    array(
        'classname' => 'local_kwezi_core\task\sync_enrollments',
        'blocking' => 0,
        'minute' => '15',
        'hour' => '*/4',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*'
    ),
    array(
        'classname' => 'local_kwezi_core\task\calculate_teacher_earnings',
        'blocking' => 0,
        'minute' => '30',
        'hour' => '2',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*'
    ),
    array(
        'classname' => 'local_kwezi_core\task\cleanup_old_sessions',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '3',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*'
    ),
    array(
        'classname' => 'local_kwezi_core\task\cleanup_proctoring_data',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '4',
        'day' => '1',
        'month' => '*',
        'dayofweek' => '*'
    ),
    array(
        'classname' => 'local_kwezi_core\task\update_teacher_ratings',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '1',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*'
    ),
    array(
        'classname' => 'local_kwezi_core\task\send_renewal_reminders',
        'blocking' => 0,
        'minute' => '0',
        'hour' => '9',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*'
    )
);
