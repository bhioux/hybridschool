<?php
/**
 * Kwezi Subscription Enrollment Plugin
 *
 * @package    enrol_kwezi_subscription
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'enrol_kwezi_subscription';
$plugin->version = 2026030200;
$plugin->requires = 2021051700;
$plugin->maturity = MATURITY_STABLE;
$plugin->release = 'v1.0.0';
$plugin->dependencies = array(
    'local_kwezi_core' => 2026030200
);
