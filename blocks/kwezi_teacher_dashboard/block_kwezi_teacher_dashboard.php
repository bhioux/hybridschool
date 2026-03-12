<?php
/**
 * Kwezi Teacher Dashboard Block
 *
 * @package    block_kwezi_teacher_dashboard
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

class block_kwezi_teacher_dashboard extends block_base {
    
    public function init() {
        $this->title = get_string('pluginname', 'block_kwezi_teacher_dashboard');
    }
    
    public function get_content() {
        global $USER, $DB, $OUTPUT;
        
        if ($this->content !== null) {
            return $this->content;
        }
        
        require_once(__DIR__ . '/../../local/kwezi_core/lib.php');
        require_once(__DIR__ . '/../../local/kwezi_live/lib.php');
        require_once(__DIR__ . '/../../local/kwezi_teacher/lib.php');
        
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';
        
        // Check if user is approved teacher
        if (!kwezi_is_approved_teacher($USER->id)) {
            $this->content->text = '<p>You are not registered as a teacher.</p>';
            return $this->content;
        }
        
        // Get teacher profile
        $profile = kwezi_get_teacher_profile($USER->id);
        
        // Get upcoming sessions
        $upcoming_sessions = kwezi_get_teacher_upcoming_sessions($USER->id, 3);
        
        // Get assignments
        $assignments = kwezi_get_teacher_assignments($USER->id);
        
        // Get total earnings
        $total_earnings = $DB->get_record_sql(
            "SELECT SUM(total_amount) as total FROM {kwezi_teacher_earnings} WHERE teacher_id = :teacherid",
            ['teacherid' => $USER->id]
        );
        $earnings = $total_earnings->total ?? 0;
        
        // Get pending payouts
        $pending_earnings = $DB->get_record_sql(
            "SELECT SUM(total_amount) as total FROM {kwezi_teacher_earnings} 
             WHERE teacher_id = :teacherid AND payout_status = 'pending'",
            ['teacherid' => $USER->id]
        );
        $pending = $pending_earnings->total ?? 0;
        
        // Build HTML
        $html = '<div class="kwezi-teacher-dashboard">';
        
        // Profile Summary
        $html .= '<div class="dashboard-section">';
        $html .= '<h3>My Profile</h3>';
        $html .= '<div class="teacher-profile">';
        $html .= '<p><strong>Rating:</strong> ' . number_format($profile->rating, 2) . ' / 5.0</p>';
        $html .= '<p><strong>Total Sessions:</strong> ' . $profile->total_sessions . '</p>';
        $html .= '<p><strong>Hourly Rate:</strong> $' . number_format($profile->hourly_rate, 2) . '</p>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Upcoming Sessions
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Upcoming Sessions</h3>';
        if (empty($upcoming_sessions)) {
            $html .= '<p class="text-muted">No scheduled sessions</p>';
        } else {
            foreach ($upcoming_sessions as $session) {
                $html .= '<div class="session-item mb-2">';
                $html .= '<strong>' . $session->course_name . '</strong><br>';
                $html .= '<small>' . userdate($session->start_time) . '</small><br>';
                $html .= '<a href="/local/kwezi_live/start.php?session=' . $session->id . '" class="btn btn-primary btn-sm">Start Session</a>';
                $html .= '</div>';
            }
        }
        $html .= '</div>';
        
        // Earnings Summary
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Earnings</h3>';
        $html .= '<div class="row">';
        $html .= '<div class="col-md-6">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">$' . number_format($earnings, 2) . '</div>';
        $html .= '<div class="stat-card-label">Total Earnings</div>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '<div class="col-md-6">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">$' . number_format($pending, 2) . '</div>';
        $html .= '<div class="stat-card-label">Pending Payout</div>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Assignments
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>My Assignments</h3>';
        if (empty($assignments)) {
            $html .= '<p class="text-muted">No category assignments</p>';
        } else {
            foreach ($assignments as $assignment) {
                $html .= '<div class="assignment-item mb-2">';
                $html .= '<strong>' . $assignment->category_name . '</strong><br>';
                $html .= '<small>Students: ' . $assignment->active_students_count . ' / ' . $assignment->max_students . '</small>';
                $html .= '</div>';
            }
        }
        $html .= '</div>';
        
        $html .= '</div>';
        
        $this->content->text = $html;
        
        return $this->content;
    }
    
    function applicable_formats() {
        return array('my' => true);
    }
}
