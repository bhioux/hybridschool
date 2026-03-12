<?php
/**
 * Kwezi Teacher Application Plugin
 *
 * @package    local_kwezi_teacher
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_kwezi_teacher';
$plugin->version = 2026030200;
$plugin->requires = 2021051700;
$plugin->maturity = MATURITY_STABLE;
$plugin->release = 'v1.0.0';
$plugin->dependencies = array(
    'local_kwezi_core' => 2026030200
);
