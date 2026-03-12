<?php
/**
 * Kwezi Teacher Application - Main Library
 *
 * @package    local_kwezi_teacher
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/kwezi_core/lib.php');

/**
 * Submit teacher application
 *
 * @param int $userid User ID
 * @param string $qualifications Qualifications text
 * @param string $resumepath Path to uploaded resume
 * @return int Application ID
 */
function kwezi_submit_teacher_application($userid, $qualifications, $resumepath = '') {
    global $DB;
    
    // Check if user already has pending or approved application
    $existing = $DB->get_record('kwezi_teacher_applications', [
        'user_id' => $userid,
        'status' => 'pending'
    ]);
    
    if ($existing) {
        throw new moodle_exception('applicationexists', 'local_kwezi_teacher');
    }
    
    $application = new stdClass();
    $application->user_id = $userid;
    $application->qualifications = $qualifications;
    $application->resume_path = $resumepath;
    $application->status = 'pending';
    $application->created_at = time();
    $application->updated_at = time();
    
    $applicationid = $DB->insert_record('kwezi_teacher_applications', $application);
    
    // Send notification to admins
    kwezi_notify_admins_new_application($applicationid);
    
    return $applicationid;
}

/**
 * Approve teacher application
 *
 * @param int $applicationid Application ID
 * @param int $reviewerid Admin user ID
 * @param float $hourlyrate Teacher's hourly rate
 * @param string $bio Teacher bio
 * @param string $subjects Subjects (comma-separated)
 * @return bool Success
 */
function kwezi_approve_teacher_application($applicationid, $reviewerid, $hourlyrate, $bio = '', $subjects = '') {
    global $DB;
    
    $application = $DB->get_record('kwezi_teacher_applications', ['id' => $applicationid]);
    if (!$application) {
        return false;
    }
    
    // Update application status
    $application->status = 'approved';
    $application->reviewed_by = $reviewerid;
    $application->updated_at = time();
    $DB->update_record('kwezi_teacher_applications', $application);
    
    // Create teacher profile
    $profile = new stdClass();
    $profile->user_id = $application->user_id;
    $profile->hourly_rate = $hourlyrate;
    $profile->bio = $bio;
    $profile->subjects = $subjects;
    $profile->rating = 0.00;
    $profile->total_sessions = 0;
    $profile->status = 'active';
    $profile->created_at = time();
    $profile->updated_at = time();
    
    $DB->insert_record('kwezi_teacher_profiles', $profile);
    
    // Assign teacher role
    $context = context_system::instance();
    $teacherrole = $DB->get_record('role', ['shortname' => 'editingteacher']);
    if ($teacherrole) {
        role_assign($teacherrole->id, $application->user_id, $context->id);
    }
    
    // Send notification to applicant
    kwezi_notify_applicant_approved($application->user_id);
    
    return true;
}

/**
 * Reject teacher application
 *
 * @param int $applicationid Application ID
 * @param int $reviewerid Admin user ID
 * @param string $reason Rejection reason
 * @return bool Success
 */
function kwezi_reject_teacher_application($applicationid, $reviewerid, $reason = '') {
    global $DB;
    
    $application = $DB->get_record('kwezi_teacher_applications', ['id' => $applicationid]);
    if (!$application) {
        return false;
    }
    
    $application->status = 'rejected';
    $application->reviewed_by = $reviewerid;
    $application->updated_at = time();
    
    $DB->update_record('kwezi_teacher_applications', $application);
    
    // Send notification to applicant
    kwezi_notify_applicant_rejected($application->user_id, $reason);
    
    return true;
}

/**
 * Get pending teacher applications
 *
 * @return array Applications
 */
function kwezi_get_pending_applications() {
    global $DB;
    
    return $DB->get_records_sql(
        "SELECT a.*, u.firstname, u.lastname, u.email
         FROM {kwezi_teacher_applications} a
         JOIN {user} u ON a.user_id = u.id
         WHERE a.status = 'pending'
         ORDER BY a.created_at ASC"
    );
}

/**
 * Get teacher application by user
 *
 * @param int $userid User ID
 * @return object|false Application or false
 */
function kwezi_get_user_application($userid) {
    global $DB;
    
    return $DB->get_record_sql(
        "SELECT * FROM {kwezi_teacher_applications}
         WHERE user_id = :userid
         ORDER BY created_at DESC
         LIMIT 1",
        ['userid' => $userid]
    );
}

/**
 * Update teacher profile
 *
 * @param int $userid User ID
 * @param array $data Profile data
 * @return bool Success
 */
function kwezi_update_teacher_profile($userid, $data) {
    global $DB;
    
    $profile = $DB->get_record('kwezi_teacher_profiles', ['user_id' => $userid]);
    if (!$profile) {
        return false;
    }
    
    if (isset($data['hourly_rate'])) {
        $profile->hourly_rate = $data['hourly_rate'];
    }
    if (isset($data['bio'])) {
        $profile->bio = $data['bio'];
    }
    if (isset($data['subjects'])) {
        $profile->subjects = $data['subjects'];
    }
    if (isset($data['status'])) {
        $profile->status = $data['status'];
    }
    
    $profile->updated_at = time();
    
    return $DB->update_record('kwezi_teacher_profiles', $profile);
}

/**
 * Assign teacher to category
 *
 * @param int $teacherid Teacher user ID
 * @param int $categoryid Category ID
 * @param int $maxstudents Maximum students
 * @return int Assignment ID
 */
function kwezi_assign_teacher_to_category($teacherid, $categoryid, $maxstudents = 30) {
    global $DB;
    
    // Check if already assigned
    $existing = $DB->get_record('kwezi_teacher_assignments', [
        'teacher_id' => $teacherid,
        'category_id' => $categoryid,
        'status' => 'active'
    ]);
    
    if ($existing) {
        return $existing->id;
    }
    
    $assignment = new stdClass();
    $assignment->teacher_id = $teacherid;
    $assignment->category_id = $categoryid;
    $assignment->max_students = $maxstudents;
    $assignment->active_students_count = 0;
    $assignment->status = 'active';
    $assignment->created_at = time();
    $assignment->updated_at = time();
    
    return $DB->insert_record('kwezi_teacher_assignments', $assignment);
}

/**
 * Get teacher assignments
 *
 * @param int $teacherid Teacher user ID
 * @return array Assignments
 */
function kwezi_get_teacher_assignments($teacherid) {
    global $DB;
    
    return $DB->get_records_sql(
        "SELECT a.*, c.name as category_name
         FROM {kwezi_teacher_assignments} a
         JOIN {course_categories} c ON a.category_id = c.id
         WHERE a.teacher_id = :teacherid
         AND a.status = 'active'
         ORDER BY c.name ASC",
        ['teacherid' => $teacherid]
    );
}

/**
 * Get teachers by category
 *
 * @param int $categoryid Category ID
 * @return array Teachers
 */
function kwezi_get_category_teachers($categoryid) {
    global $DB;
    
    return $DB->get_records_sql(
        "SELECT p.*, u.firstname, u.lastname, u.email, a.max_students, a.active_students_count
         FROM {kwezi_teacher_profiles} p
         JOIN {user} u ON p.user_id = u.id
         JOIN {kwezi_teacher_assignments} a ON p.user_id = a.teacher_id
         WHERE a.category_id = :categoryid
         AND a.status = 'active'
         AND p.status = 'active'
         ORDER BY p.rating DESC",
        ['categoryid' => $categoryid]
    );
}

/**
 * Update teacher rating
 *
 * @param int $teacherid Teacher user ID
 * @return bool Success
 */
function kwezi_update_teacher_rating($teacherid) {
    global $DB;
    
    $profile = $DB->get_record('kwezi_teacher_profiles', ['user_id' => $teacherid]);
    if (!$profile) {
        return false;
    }
    
    // Calculate average rating from student feedback
    // This would integrate with a rating/review system
    // For now, we'll calculate based on session completion rate
    
    $total_sessions = $DB->count_records('kwezi_class_sessions', [
        'teacher_id' => $teacherid,
        'status' => 'completed'
    ]);
    
    $profile->total_sessions = $total_sessions;
    
    // Simple rating calculation (in production, use actual student ratings)
    $profile->rating = min(5.0, 3.5 + ($total_sessions * 0.01));
    $profile->updated_at = time();
    
    return $DB->update_record('kwezi_teacher_profiles', $profile);
}

/**
 * Suspend teacher
 *
 * @param int $teacherid Teacher user ID
 * @param string $reason Suspension reason
 * @return bool Success
 */
function kwezi_suspend_teacher($teacherid, $reason = '') {
    global $DB;
    
    $profile = $DB->get_record('kwezi_teacher_profiles', ['user_id' => $teacherid]);
    if (!$profile) {
        return false;
    }
    
    $profile->status = 'suspended';
    $profile->updated_at = time();
    
    $DB->update_record('kwezi_teacher_profiles', $profile);
    
    // Cancel upcoming sessions
    $upcoming = $DB->get_records('kwezi_class_sessions', [
        'teacher_id' => $teacherid,
        'status' => 'scheduled'
    ]);
    
    foreach ($upcoming as $session) {
        $session->status = 'cancelled';
        $session->updated_at = time();
        $DB->update_record('kwezi_class_sessions', $session);
    }
    
    return true;
}

/**
 * Notify admins of new application
 *
 * @param int $applicationid Application ID
 */
function kwezi_notify_admins_new_application($applicationid) {
    // Implementation would send email/notification to admins
    // Placeholder for now
}

/**
 * Notify applicant of approval
 *
 * @param int $userid User ID
 */
function kwezi_notify_applicant_approved($userid) {
    // Implementation would send email/notification
    // Placeholder for now
}

/**
 * Notify applicant of rejection
 *
 * @param int $userid User ID
 * @param string $reason Rejection reason
 */
function kwezi_notify_applicant_rejected($userid, $reason) {
    // Implementation would send email/notification
    // Placeholder for now
}
