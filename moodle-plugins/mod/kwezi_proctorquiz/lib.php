<?php
/**
 * Kwezi Proctored Quiz - Main Library
 *
 * @package    mod_kwezi_proctorquiz
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/kwezi_core/lib.php');

/**
 * Create proctoring session for quiz attempt
 *
 * @param int $quizid Quiz ID
 * @param int $attemptid Attempt ID
 * @param int $userid User ID
 * @return int Proctor attempt ID
 */
function kwezi_create_proctor_session($quizid, $attemptid, $userid) {
    global $DB;
    
    $proctor = new stdClass();
    $proctor->quiz_id = $quizid;
    $proctor->attempt_id = $attemptid;
    $proctor->user_id = $userid;
    $proctor->risk_score = 0;
    $proctor->violations_count = 0;
    $proctor->status = 'in_progress';
    $proctor->created_at = time();
    $proctor->updated_at = time();
    
    return $DB->insert_record('kwezi_proctor_attempts', $proctor);
}

/**
 * Log a proctoring violation
 *
 * @param int $proctorattemptid Proctor attempt ID
 * @param string $violationtype Type of violation
 * @param string $severity Severity level (low/medium/high)
 * @param string $description Description
 * @param string $snapshotpath Path to snapshot image
 * @return bool Success
 */
function kwezi_log_violation($proctorattemptid, $violationtype, $severity = 'medium', 
                             $description = '', $snapshotpath = '') {
    global $DB;
    
    $violation = new stdClass();
    $violation->proctor_attempt_id = $proctorattemptid;
    $violation->violation_type = $violationtype;
    $violation->severity = $severity;
    $violation->description = $description;
    $violation->snapshot_path = $snapshotpath;
    $violation->timestamp = time();
    $violation->created_at = time();
    
    $violationid = $DB->insert_record('kwezi_proctor_violations', $violation);
    
    // Update proctor attempt
    $proctor = $DB->get_record('kwezi_proctor_attempts', ['id' => $proctorattemptid]);
    if ($proctor) {
        $proctor->violations_count++;
        
        // Calculate risk score based on severity
        $severity_scores = [
            'low' => 5,
            'medium' => 15,
            'high' => 30
        ];
        $proctor->risk_score += $severity_scores[$severity] ?? 10;
        $proctor->updated_at = time();
        
        $DB->update_record('kwezi_proctor_attempts', $proctor);
    }
    
    return true;
}

/**
 * Get violation types
 *
 * @return array
 */
function kwezi_get_violation_types() {
    return [
        'face_not_detected' => 'Face not detected',
        'multiple_faces' => 'Multiple faces detected',
        'face_changed' => 'Different person detected',
        'tab_switch' => 'Tab switching detected',
        'window_blur' => 'Window lost focus',
        'copy_paste' => 'Copy/paste attempted',
        'right_click' => 'Right click detected',
        'suspicious_movement' => 'Suspicious movement',
        'audio_detected' => 'Audio/voice detected',
        'phone_detected' => 'Phone detected in frame'
    ];
}

/**
 * Complete proctoring session
 *
 * @param int $proctorattemptid Proctor attempt ID
 * @return bool Success
 */
function kwezi_complete_proctor_session($proctorattemptid) {
    global $DB;
    
    $proctor = $DB->get_record('kwezi_proctor_attempts', ['id' => $proctorattemptid]);
    if (!$proctor) {
        return false;
    }
    
    $proctor->status = 'completed';
    $proctor->updated_at = time();
    
    return $DB->update_record('kwezi_proctor_attempts', $proctor);
}

/**
 * Get proctoring report for attempt
 *
 * @param int $attemptid Attempt ID
 * @return object|false
 */
function kwezi_get_proctoring_report($attemptid) {
    global $DB;
    
    $proctor = $DB->get_record('kwezi_proctor_attempts', ['attempt_id' => $attemptid]);
    if (!$proctor) {
        return false;
    }
    
    // Get violations
    $violations = $DB->get_records('kwezi_proctor_violations', 
        ['proctor_attempt_id' => $proctor->id],
        'timestamp ASC'
    );
    
    $proctor->violations = $violations;
    
    // Calculate risk level
    if ($proctor->risk_score < 20) {
        $proctor->risk_level = 'Low';
    } elseif ($proctor->risk_score < 50) {
        $proctor->risk_level = 'Medium';
    } else {
        $proctor->risk_level = 'High';
    }
    
    return $proctor;
}

/**
 * Get all violations for proctor attempt
 *
 * @param int $proctorattemptid Proctor attempt ID
 * @return array
 */
function kwezi_get_violations($proctorattemptid) {
    global $DB;
    
    return $DB->get_records('kwezi_proctor_violations',
        ['proctor_attempt_id' => $proctorattemptid],
        'timestamp ASC'
    );
}

/**
 * Check if proctoring is enabled for quiz
 *
 * @param int $quizid Quiz ID
 * @return bool
 */
function kwezi_is_proctoring_enabled($quizid) {
    global $DB;
    
    // Check quiz settings (would be stored in mdl_quiz or custom table)
    // For now, return true for all quizzes
    return true;
}

/**
 * Save webcam snapshot
 *
 * @param int $proctorattemptid Proctor attempt ID
 * @param string $imagedata Base64 encoded image data
 * @return string|false Path to saved image or false on failure
 */
function kwezi_save_snapshot($proctorattemptid, $imagedata) {
    global $CFG;
    
    // Create snapshots directory
    $snapshotdir = $CFG->dataroot . '/kwezi_proctor_snapshots/' . $proctorattemptid;
    if (!file_exists($snapshotdir)) {
        mkdir($snapshotdir, 0755, true);
    }
    
    // Decode and save image
    $imagedata = str_replace('data:image/png;base64,', '', $imagedata);
    $imagedata = str_replace(' ', '+', $imagedata);
    $data = base64_decode($imagedata);
    
    $filename = time() . '_' . uniqid() . '.png';
    $filepath = $snapshotdir . '/' . $filename;
    
    if (file_put_contents($filepath, $data)) {
        return 'kwezi_proctor_snapshots/' . $proctorattemptid . '/' . $filename;
    }
    
    return false;
}

/**
 * Delete old proctoring data (for privacy/cleanup)
 *
 * @param int $days Delete data older than this many days
 * @return int Number of records deleted
 */
function kwezi_cleanup_old_proctoring_data($days = 90) {
    global $DB;
    
    $cutoff = time() - ($days * 24 * 60 * 60);
    
    // Get old attempts
    $old_attempts = $DB->get_records_select('kwezi_proctor_attempts',
        'created_at < :cutoff',
        ['cutoff' => $cutoff]
    );
    
    $count = 0;
    foreach ($old_attempts as $attempt) {
        // Delete violations
        $DB->delete_records('kwezi_proctor_violations', ['proctor_attempt_id' => $attempt->id]);
        
        // Delete snapshots
        // Would delete files here
        
        // Delete attempt
        $DB->delete_records('kwezi_proctor_attempts', ['id' => $attempt->id]);
        $count++;
    }
    
    return $count;
}
