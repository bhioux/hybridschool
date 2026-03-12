<?php
/**
 * Kwezi Core Plugin Library
 *
 * @package    local_kwezi_core
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Check if user has active subscription for category
 *
 * @param int $userid User ID
 * @param int $categoryid Category ID
 * @return bool
 */
function kwezi_has_active_subscription($userid, $categoryid) {
    global $DB;
    
    $now = time();
    $subscription = $DB->get_record_sql(
        "SELECT * FROM {kwezi_student_subscriptions} 
         WHERE user_id = :userid 
         AND category_id = :categoryid 
         AND status = 'active' 
         AND start_date <= :now 
         AND end_date >= :now",
        ['userid' => $userid, 'categoryid' => $categoryid, 'now' => $now]
    );
    
    return !empty($subscription);
}

/**
 * Get user's active subscriptions
 *
 * @param int $userid User ID
 * @return array
 */
function kwezi_get_user_subscriptions($userid) {
    global $DB;
    
    return $DB->get_records_sql(
        "SELECT s.*, p.name as plan_name, p.price 
         FROM {kwezi_student_subscriptions} s
         JOIN {kwezi_subscription_plans} p ON s.plan_id = p.id
         WHERE s.user_id = :userid
         ORDER BY s.created_at DESC",
        ['userid' => $userid]
    );
}

/**
 * Check if user is approved teacher
 *
 * @param int $userid User ID
 * @return bool
 */
function kwezi_is_approved_teacher($userid) {
    global $DB;
    
    $profile = $DB->get_record('kwezi_teacher_profiles', 
        ['user_id' => $userid, 'status' => 'active']);
    
    return !empty($profile);
}

/**
 * Get teacher profile
 *
 * @param int $userid User ID
 * @return object|false
 */
function kwezi_get_teacher_profile($userid) {
    global $DB;
    
    return $DB->get_record('kwezi_teacher_profiles', ['user_id' => $userid]);
}

/**
 * Calculate teacher earnings for a session
 *
 * @param int $sessionid Session ID
 * @return float
 */
function kwezi_calculate_session_earnings($sessionid) {
    global $DB;
    
    $session = $DB->get_record('kwezi_class_sessions', ['id' => $sessionid]);
    if (!$session) {
        return 0;
    }
    
    $teacher_profile = kwezi_get_teacher_profile($session->teacher_id);
    if (!$teacher_profile) {
        return 0;
    }
    
    // Calculate based on duration and hourly rate
    $hours = $session->duration_minutes / 60;
    $base_amount = $teacher_profile->hourly_rate * $hours;
    
    // Add bonus per student attending
    $bonus_per_student = 2.00; // Can be configured
    $bonus_amount = $session->attendance_count * $bonus_per_student;
    
    return $base_amount + $bonus_amount;
}

/**
 * Create or update teacher earning record
 *
 * @param int $sessionid Session ID
 * @return bool
 */
function kwezi_record_teacher_earning($sessionid) {
    global $DB;
    
    $session = $DB->get_record('kwezi_class_sessions', ['id' => $sessionid]);
    if (!$session) {
        return false;
    }
    
    // Check if already exists
    $existing = $DB->get_record('kwezi_teacher_earnings', ['session_id' => $sessionid]);
    
    $teacher_profile = kwezi_get_teacher_profile($session->teacher_id);
    $hours = $session->duration_minutes / 60;
    $calculated_amount = $teacher_profile->hourly_rate * $hours;
    $bonus_amount = $session->attendance_count * 2.00;
    $total_amount = $calculated_amount + $bonus_amount;
    
    $earning = new stdClass();
    $earning->teacher_id = $session->teacher_id;
    $earning->session_id = $sessionid;
    $earning->calculated_amount = $calculated_amount;
    $earning->bonus_amount = $bonus_amount;
    $earning->total_amount = $total_amount;
    $earning->payout_status = 'pending';
    $earning->updated_at = time();
    
    if ($existing) {
        $earning->id = $existing->id;
        return $DB->update_record('kwezi_teacher_earnings', $earning);
    } else {
        $earning->created_at = time();
        return $DB->insert_record('kwezi_teacher_earnings', $earning);
    }
}

/**
 * Expire old subscriptions (cron task)
 *
 * @return int Number of subscriptions expired
 */
function kwezi_expire_old_subscriptions() {
    global $DB;
    
    $now = time();
    $expired = $DB->get_records_sql(
        "SELECT * FROM {kwezi_student_subscriptions} 
         WHERE status = 'active' 
         AND end_date < :now",
        ['now' => $now]
    );
    
    $count = 0;
    foreach ($expired as $subscription) {
        $subscription->status = 'expired';
        $subscription->updated_at = time();
        $DB->update_record('kwezi_student_subscriptions', $subscription);
        $count++;
    }
    
    return $count;
}

/**
 * Get subscription plans for category
 *
 * @param int $categoryid Category ID
 * @return array
 */
function kwezi_get_category_plans($categoryid) {
    global $DB;
    
    return $DB->get_records('kwezi_subscription_plans', 
        ['category_id' => $categoryid, 'status' => 'active'],
        'price ASC'
    );
}
