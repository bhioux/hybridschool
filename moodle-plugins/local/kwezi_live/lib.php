<?php
/**
 * Kwezi Live Video Conference - Main Library
 *
 * @package    local_kwezi_live
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/kwezi_core/lib.php');

/**
 * Create a new live class session
 *
 * @param int $teacherid Teacher ID
 * @param int $courseid Course ID
 * @param int $starttime Start timestamp
 * @param int $durationminutes Duration in minutes
 * @return int Session ID
 */
function kwezi_create_live_session($teacherid, $courseid, $starttime, $durationminutes = 60) {
    global $DB;
    
    // Generate unique room ID
    $roomid = kwezi_generate_room_id($courseid);
    
    $session = new stdClass();
    $session->teacher_id = $teacherid;
    $session->course_id = $courseid;
    $session->start_time = $starttime;
    $session->end_time = $starttime + ($durationminutes * 60);
    $session->duration_minutes = $durationminutes;
    $session->video_room_id = $roomid;
    $session->attendance_count = 0;
    $session->status = 'scheduled';
    $session->created_at = time();
    $session->updated_at = time();
    
    return $DB->insert_record('kwezi_class_sessions', $session);
}

/**
 * Generate unique room ID for Jitsi
 *
 * @param int $courseid Course ID
 * @return string Room ID
 */
function kwezi_generate_room_id($courseid) {
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    return "kwezi_course{$courseid}_{$timestamp}_{$random}";
}

/**
 * Get Jitsi meeting URL
 *
 * @param string $roomid Room ID
 * @return string Jitsi URL
 */
function kwezi_get_jitsi_url($roomid) {
    $config = get_config('local_kwezi_live');
    $jitsi_domain = $config->jitsi_domain ?? 'meet.jit.si';
    
    return "https://{$jitsi_domain}/{$roomid}";
}

/**
 * Start a live session
 *
 * @param int $sessionid Session ID
 * @return bool Success
 */
function kwezi_start_session($sessionid) {
    global $DB;
    
    $session = $DB->get_record('kwezi_class_sessions', ['id' => $sessionid]);
    if (!$session) {
        return false;
    }
    
    $session->status = 'active';
    $session->start_time = time(); // Update actual start time
    $session->updated_at = time();
    
    return $DB->update_record('kwezi_class_sessions', $session);
}

/**
 * End a live session
 *
 * @param int $sessionid Session ID
 * @return bool Success
 */
function kwezi_end_session($sessionid) {
    global $DB;
    
    $session = $DB->get_record('kwezi_class_sessions', ['id' => $sessionid]);
    if (!$session) {
        return false;
    }
    
    $session->status = 'completed';
    $session->end_time = time();
    $session->duration_minutes = round(($session->end_time - $session->start_time) / 60);
    $session->updated_at = time();
    
    $DB->update_record('kwezi_class_sessions', $session);
    
    // Calculate teacher earnings
    kwezi_record_teacher_earning($sessionid);
    
    return true;
}

/**
 * Record student attendance
 *
 * @param int $sessionid Session ID
 * @param int $userid User ID
 * @param string $action 'join' or 'leave'
 * @return bool Success
 */
function kwezi_record_attendance($sessionid, $userid, $action) {
    global $DB;
    
    $session = $DB->get_record('kwezi_class_sessions', ['id' => $sessionid]);
    if (!$session) {
        return false;
    }
    
    if ($action === 'join') {
        // Check if already has attendance record
        $existing = $DB->get_record('kwezi_session_attendance', [
            'session_id' => $sessionid,
            'user_id' => $userid
        ]);
        
        if ($existing) {
            // Update join time
            $existing->join_time = time();
            $DB->update_record('kwezi_session_attendance', $existing);
        } else {
            // Create new attendance record
            $attendance = new stdClass();
            $attendance->session_id = $sessionid;
            $attendance->user_id = $userid;
            $attendance->join_time = time();
            $attendance->created_at = time();
            
            $DB->insert_record('kwezi_session_attendance', $attendance);
            
            // Update session attendance count
            $session->attendance_count++;
            $session->updated_at = time();
            $DB->update_record('kwezi_class_sessions', $session);
        }
    } elseif ($action === 'leave') {
        $attendance = $DB->get_record('kwezi_session_attendance', [
            'session_id' => $sessionid,
            'user_id' => $userid
        ]);
        
        if ($attendance && $attendance->join_time) {
            $attendance->leave_time = time();
            $attendance->duration_minutes = round(($attendance->leave_time - $attendance->join_time) / 60);
            $DB->update_record('kwezi_session_attendance', $attendance);
        }
    }
    
    return true;
}

/**
 * Get upcoming sessions for teacher
 *
 * @param int $teacherid Teacher ID
 * @param int $limit Number of sessions to return
 * @return array Sessions
 */
function kwezi_get_teacher_upcoming_sessions($teacherid, $limit = 10) {
    global $DB;
    
    $now = time();
    return $DB->get_records_sql(
        "SELECT s.*, c.fullname as course_name 
         FROM {kwezi_class_sessions} s
         JOIN {course} c ON s.course_id = c.id
         WHERE s.teacher_id = :teacherid 
         AND s.start_time >= :now 
         AND s.status = 'scheduled'
         ORDER BY s.start_time ASC
         LIMIT :limit",
        ['teacherid' => $teacherid, 'now' => $now, 'limit' => $limit]
    );
}

/**
 * Get upcoming sessions for student
 *
 * @param int $userid User ID
 * @param int $limit Number of sessions to return
 * @return array Sessions
 */
function kwezi_get_student_upcoming_sessions($userid, $limit = 10) {
    global $DB;
    
    $now = time();
    
    // Get user's active subscriptions
    $subscriptions = kwezi_get_user_subscriptions($userid);
    $categoryids = array_map(function($sub) {
        return $sub->category_id;
    }, $subscriptions);
    
    if (empty($categoryids)) {
        return [];
    }
    
    list($insql, $params) = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED);
    $params['now'] = $now;
    $params['limit'] = $limit;
    
    return $DB->get_records_sql(
        "SELECT s.*, c.fullname as course_name, c.category 
         FROM {kwezi_class_sessions} s
         JOIN {course} c ON s.course_id = c.id
         WHERE c.category $insql
         AND s.start_time >= :now 
         AND s.status IN ('scheduled', 'active')
         ORDER BY s.start_time ASC
         LIMIT :limit",
        $params
    );
}

/**
 * Get active session for course
 *
 * @param int $courseid Course ID
 * @return object|false Session or false
 */
function kwezi_get_active_session($courseid) {
    global $DB;
    
    $now = time();
    
    // Get sessions that are active or scheduled within the last hour
    return $DB->get_record_sql(
        "SELECT * FROM {kwezi_class_sessions}
         WHERE course_id = :courseid
         AND status IN ('active', 'scheduled')
         AND start_time <= :now
         AND end_time >= :now
         ORDER BY start_time DESC
         LIMIT 1",
        ['courseid' => $courseid, 'now' => $now]
    );
}

/**
 * Get session attendance list
 *
 * @param int $sessionid Session ID
 * @return array Attendance records with user info
 */
function kwezi_get_session_attendance($sessionid) {
    global $DB;
    
    return $DB->get_records_sql(
        "SELECT a.*, u.firstname, u.lastname, u.email
         FROM {kwezi_session_attendance} a
         JOIN {user} u ON a.user_id = u.id
         WHERE a.session_id = :sessionid
         ORDER BY a.join_time ASC",
        ['sessionid' => $sessionid]
    );
}

/**
 * Generate Jitsi JWT token (for secure domain)
 *
 * @param string $roomid Room ID
 * @param int $userid User ID
 * @param string $role 'moderator' or 'participant'
 * @return string JWT token
 */
function kwezi_generate_jitsi_token($roomid, $userid, $role = 'participant') {
    global $DB, $CFG;
    
    $config = get_config('local_kwezi_live');
    $app_id = $config->jitsi_app_id ?? '';
    $app_secret = $config->jitsi_app_secret ?? '';
    
    if (empty($app_id) || empty($app_secret)) {
        return '';
    }
    
    $user = $DB->get_record('user', ['id' => $userid]);
    
    $payload = [
        'context' => [
            'user' => [
                'name' => fullname($user),
                'email' => $user->email,
                'id' => $userid
            ]
        ],
        'aud' => 'jitsi',
        'iss' => $app_id,
        'sub' => $config->jitsi_domain ?? 'meet.jit.si',
        'room' => $roomid,
        'moderator' => ($role === 'moderator'),
        'exp' => time() + 7200 // 2 hours
    ];
    
    // In production, use proper JWT library
    // For now, return empty string (works with public Jitsi)
    return '';
}

/**
 * Clean up old sessions (cron task)
 *
 * @return int Number of sessions cleaned up
 */
function kwezi_cleanup_old_sessions() {
    global $DB;
    
    $cutoff = time() - (24 * 60 * 60); // 24 hours ago
    
    $old_sessions = $DB->get_records_select('kwezi_class_sessions',
        'status = :scheduled AND start_time < :cutoff',
        ['scheduled' => 'scheduled', 'cutoff' => $cutoff]
    );
    
    $count = 0;
    foreach ($old_sessions as $session) {
        $session->status = 'cancelled';
        $session->updated_at = time();
        $DB->update_record('kwezi_class_sessions', $session);
        $count++;
    }
    
    return $count;
}
