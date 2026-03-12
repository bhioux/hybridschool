<?php
/**
 * Kwezi Student Dashboard Block
 *
 * @package    block_kwezi_student_dashboard
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

class block_kwezi_student_dashboard extends block_base {
    
    public function init() {
        $this->title = get_string('pluginname', 'block_kwezi_student_dashboard');
    }
    
    public function get_content() {
        global $USER, $DB, $OUTPUT;
        
        if ($this->content !== null) {
            return $this->content;
        }
        
        require_once(__DIR__ . '/../../local/kwezi_core/lib.php');
        require_once(__DIR__ . '/../../local/kwezi_live/lib.php');
        
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';
        
        // Get active subscriptions
        $subscriptions = kwezi_get_user_subscriptions($USER->id);
        
        // Get upcoming live classes
        $upcoming_sessions = kwezi_get_student_upcoming_sessions($USER->id, 3);
        
        // Get quiz performance (simplified)
        $quiz_attempts = $DB->count_records('quiz_attempts', ['userid' => $USER->id]);
        
        // Build HTML
        $html = '<div class="kwezi-student-dashboard">';
        
        // Subscription Status
        $html .= '<div class="dashboard-section">';
        $html .= '<h3>My Subscriptions</h3>';
        if (empty($subscriptions)) {
            $html .= '<p class="text-muted">No active subscriptions</p>';
            $html .= '<a href="/local/kwezi_core/subscribe.php" class="btn btn-primary btn-sm">Subscribe Now</a>';
        } else {
            foreach ($subscriptions as $sub) {
                $status_class = $sub->status === 'active' ? 'success' : 'warning';
                $html .= '<div class="subscription-item mb-2">';
                $html .= '<span class="badge badge-' . $status_class . '">' . ucfirst($sub->status) . '</span> ';
                $html .= $sub->plan_name;
                $html .= '<br><small>Expires: ' . userdate($sub->end_date) . '</small>';
                $html .= '</div>';
            }
        }
        $html .= '</div>';
        
        // Upcoming Live Classes
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Upcoming Live Classes</h3>';
        if (empty($upcoming_sessions)) {
            $html .= '<p class="text-muted">No scheduled classes</p>';
        } else {
            foreach ($upcoming_sessions as $session) {
                $html .= '<div class="session-item mb-2">';
                $html .= '<strong>' . $session->course_name . '</strong><br>';
                $html .= '<small>' . userdate($session->start_time) . '</small><br>';
                if ($session->status === 'active') {
                    $html .= '<span class="live-indicator">LIVE NOW</span> ';
                    $html .= '<a href="/local/kwezi_live/join.html?session=' . $session->id . '&room=' . $session->video_room_id . '" class="btn btn-danger btn-sm" target="_blank">Join Now</a>';
                }
                $html .= '</div>';
            }
        }
        $html .= '</div>';
        
        // Quiz Performance
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Quiz Performance</h3>';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">' . $quiz_attempts . '</div>';
        $html .= '<div class="stat-card-label">Quizzes Attempted</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        
        $this->content->text = $html;
        
        return $this->content;
    }
    
    public function applicable_formats() {
        return array('my' => true);
    }
}
