<?php
/**
 * Kwezi Proctored Quiz Module
 *
 * @package    mod_kwezi_proctorquiz
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'mod_kwezi_proctorquiz';
$plugin->version = 2026030200;
$plugin->requires = 2021051700;
$plugin->maturity = MATURITY_STABLE;
$plugin->release = 'v1.0.0';
$plugin->dependencies = array(
    'local_kwezi_core' => 2026030200,
    'mod_quiz' => 2021051700
);
