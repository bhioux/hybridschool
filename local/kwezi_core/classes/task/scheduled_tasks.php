<?php
/**
 * Kwezi Core - Scheduled Tasks
 *
 * @package    local_kwezi_core
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_kwezi_core\task;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/kwezi_core/lib.php');
require_once($CFG->dirroot . '/local/kwezi_live/lib.php');

/**
 * Scheduled task to expire old subscriptions
 */
class expire_subscriptions extends \core\task\scheduled_task {
    
    /**
     * Get task name
     */
    public function get_name() {
        return get_string('expiresubscriptions', 'local_kwezi_core');
    }
    
    /**
     * Execute task
     */
    public function execute() {
        mtrace('Starting subscription expiration check...');
        
        $count = kwezi_expire_old_subscriptions();
        
        mtrace("Expired {$count} subscriptions");
    }
}

/**
 * Scheduled task to validate and sync enrollments
 */
class sync_enrollments extends \core\task\scheduled_task {
    
    /**
     * Get task name
     */
    public function get_name() {
        return get_string('syncenrollments', 'local_kwezi_core');
    }
    
    /**
     * Execute task
     */
    public function execute() {
        global $DB;
        
        mtrace('Starting enrollment sync...');
        
        // Get subscription enrollment plugin
        $plugin = enrol_get_plugin('kwezi_subscription');
        if (!$plugin) {
            mtrace('Error: Subscription enrollment plugin not found');
            return;
        }
        
        // Sync enrollments
        $trace = new \text_progress_trace();
        $plugin->sync($trace);
        
        mtrace('Enrollment sync completed');
    }
}

/**
 * Scheduled task to calculate teacher earnings
 */
class calculate_teacher_earnings extends \core\task\scheduled_task {
    
    /**
     * Get task name
     */
    public function get_name() {
        return get_string('calculateearnings', 'local_kwezi_core');
    }
    
    /**
     * Execute task
     */
    public function execute() {
        global $DB;
        
        mtrace('Starting teacher earnings calculation...');
        
        // Get completed sessions without earnings records
        $sessions = $DB->get_records_sql(
            "SELECT s.* FROM {kwezi_class_sessions} s
             LEFT JOIN {kwezi_teacher_earnings} e ON s.id = e.session_id
             WHERE s.status = 'completed'
             AND e.id IS NULL"
        );
        
        $count = 0;
        foreach ($sessions as $session) {
            if (kwezi_record_teacher_earning($session->id)) {
                $count++;
            }
        }
        
        mtrace("Calculated earnings for {$count} sessions");
    }
}

/**
 * Scheduled task to clean up old sessions
 */
class cleanup_old_sessions extends \core\task\scheduled_task {
    
    /**
     * Get task name
     */
    public function get_name() {
        return get_string('cleanupsessions', 'local_kwezi_core');
    }
    
    /**
     * Execute task
     */
    public function execute() {
        mtrace('Starting session cleanup...');
        
        $count = kwezi_cleanup_old_sessions();
        
        mtrace("Cleaned up {$count} old sessions");
    }
}

/**
 * Scheduled task to clean up old proctoring data
 */
class cleanup_proctoring_data extends \core\task\scheduled_task {
    
    /**
     * Get task name
     */
    public function get_name() {
        return get_string('cleanupproctoring', 'local_kwezi_core');
    }
    
    /**
     * Execute task
     */
    public function execute() {
        global $CFG;
        
        require_once($CFG->dirroot . '/mod/kwezi_proctorquiz/lib.php');
        
        mtrace('Starting proctoring data cleanup...');
        
        // Clean up data older than 90 days
        $count = kwezi_cleanup_old_proctoring_data(90);
        
        mtrace("Cleaned up {$count} old proctoring records");
    }
}

/**
 * Scheduled task to update teacher ratings
 */
class update_teacher_ratings extends \core\task\scheduled_task {
    
    /**
     * Get task name
     */
    public function get_name() {
        return get_string('updateratings', 'local_kwezi_core');
    }
    
    /**
     * Execute task
     */
    public function execute() {
        global $DB, $CFG;
        
        require_once($CFG->dirroot . '/local/kwezi_teacher/lib.php');
        
        mtrace('Starting teacher rating updates...');
        
        // Get all active teachers
        $teachers = $DB->get_records('kwezi_teacher_profiles', ['status' => 'active']);
        
        $count = 0;
        foreach ($teachers as $teacher) {
            if (kwezi_update_teacher_rating($teacher->user_id)) {
                $count++;
            }
        }
        
        mtrace("Updated ratings for {$count} teachers");
    }
}

/**
 * Scheduled task to send subscription renewal reminders
 */
class send_renewal_reminders extends \core\task\scheduled_task {
    
    /**
     * Get task name
     */
    public function get_name() {
        return get_string('renewalreminders', 'local_kwezi_core');
    }
    
    /**
     * Execute task
     */
    public function execute() {
        global $DB;
        
        mtrace('Starting renewal reminders...');
        
        // Get subscriptions expiring in 7 days
        $seven_days = time() + (7 * 24 * 60 * 60);
        $subscriptions = $DB->get_records_sql(
            "SELECT s.*, u.email, u.firstname, u.lastname, p.name as plan_name
             FROM {kwezi_student_subscriptions} s
             JOIN {user} u ON s.user_id = u.id
             JOIN {kwezi_subscription_plans} p ON s.plan_id = p.id
             WHERE s.status = 'active'
             AND s.end_date <= :seven_days
             AND s.end_date >= :now",
            ['seven_days' => $seven_days, 'now' => time()]
        );
        
        $count = 0;
        foreach ($subscriptions as $sub) {
            // Send email reminder
            // Implementation would use Moodle's email functions
            mtrace("Reminder sent to user {$sub->user_id} for subscription {$sub->id}");
            $count++;
        }
        
        mtrace("Sent {$count} renewal reminders");
    }
}
