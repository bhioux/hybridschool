<?php
/**
 * Kwezi Admin Dashboard Block
 *
 * @package    block_kwezi_admin_dashboard
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

class block_kwezi_admin_dashboard extends block_base {
    
    public function init() {
        $this->title = get_string('pluginname', 'block_kwezi_admin_dashboard');
    }
    
    public function get_content() {
        global $USER, $DB, $OUTPUT;
        
        if ($this->content !== null) {
            return $this->content;
        }
        
        require_once(__DIR__ . '/../../local/kwezi_core/lib.php');
        require_once(__DIR__ . '/../../local/kwezi_teacher/lib.php');
        
        $this->content = new stdClass();
        $this->content->text = '';
        $this->content->footer = '';
        
        // Check if user is admin
        if (!is_siteadmin()) {
            $this->content->text = '<p>Admin access only.</p>';
            return $this->content;
        }
        
        // Get statistics
        $active_subscriptions = $DB->count_records('kwezi_student_subscriptions', ['status' => 'active']);
        $total_students = $DB->count_records('kwezi_student_subscriptions');
        
        $active_teachers = $DB->count_records('kwezi_teacher_profiles', ['status' => 'active']);
        $pending_applications = $DB->count_records('kwezi_teacher_applications', ['status' => 'pending']);
        
        // Revenue
        $total_revenue = $DB->get_record_sql(
            "SELECT SUM(amount) as total FROM {kwezi_payments} WHERE status = 'completed'"
        );
        $revenue = $total_revenue->total ?? 0;
        
        // This month revenue
        $month_start = strtotime(date('Y-m-01'));
        $month_revenue = $DB->get_record_sql(
            "SELECT SUM(amount) as total FROM {kwezi_payments} 
             WHERE status = 'completed' AND created_at >= :month_start",
            ['month_start' => $month_start]
        );
        $this_month = $month_revenue->total ?? 0;
        
        // Teacher earnings
        $total_teacher_earnings = $DB->get_record_sql(
            "SELECT SUM(total_amount) as total FROM {kwezi_teacher_earnings}"
        );
        $teacher_earnings = $total_teacher_earnings->total ?? 0;
        
        $pending_payouts = $DB->get_record_sql(
            "SELECT SUM(total_amount) as total FROM {kwezi_teacher_earnings} WHERE payout_status = 'pending'"
        );
        $pending = $pending_payouts->total ?? 0;
        
        // Active sessions
        $active_sessions = $DB->count_records('kwezi_class_sessions', ['status' => 'active']);
        
        // Build HTML
        $html = '<div class="kwezi-admin-dashboard">';
        
        // Key Metrics
        $html .= '<div class="dashboard-header">';
        $html .= '<h1>Platform Overview</h1>';
        $html .= '<p>System Administration Dashboard</p>';
        $html .= '</div>';
        
        // Revenue Stats
        $html .= '<div class="dashboard-section">';
        $html .= '<h3>Revenue</h3>';
        $html .= '<div class="row">';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">$' . number_format($revenue, 2) . '</div>';
        $html .= '<div class="stat-card-label">Total Revenue</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">$' . number_format($this_month, 2) . '</div>';
        $html .= '<div class="stat-card-label">This Month</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">$' . number_format($revenue - $teacher_earnings, 2) . '</div>';
        $html .= '<div class="stat-card-label">Net Revenue</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        // Subscription Stats
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Subscriptions</h3>';
        $html .= '<div class="row">';
        
        $html .= '<div class="col-md-6">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">' . $active_subscriptions . '</div>';
        $html .= '<div class="stat-card-label">Active Subscriptions</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="col-md-6">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">' . $total_students . '</div>';
        $html .= '<div class="stat-card-label">Total Students</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        // Teacher Stats
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Teachers</h3>';
        $html .= '<div class="row">';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">' . $active_teachers . '</div>';
        $html .= '<div class="stat-card-label">Active Teachers</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">' . $pending_applications . '</div>';
        $html .= '<div class="stat-card-label">Pending Applications</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '<div class="col-md-4">';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">$' . number_format($pending, 2) . '</div>';
        $html .= '<div class="stat-card-label">Pending Payouts</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        $html .= '</div>';
        
        // Active Classes
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Live Classes</h3>';
        $html .= '<div class="stat-card">';
        $html .= '<div class="stat-card-value">' . $active_sessions . '</div>';
        $html .= '<div class="stat-card-label">Currently Active</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Quick Actions
        $html .= '<div class="dashboard-section mt-3">';
        $html .= '<h3>Quick Actions</h3>';
        $html .= '<div class="btn-group-vertical">';
        $html .= '<a href="/local/kwezi_teacher/applications.php" class="btn btn-primary mb-2">Review Teacher Applications (' . $pending_applications . ')</a>';
        $html .= '<a href="/local/kwezi_teacher/payouts.php" class="btn btn-secondary mb-2">Manage Teacher Payouts</a>';
        $html .= '<a href="/admin/category.php" class="btn btn-secondary mb-2">Manage Categories & Plans</a>';
        $html .= '<a href="/report/kwezi_analytics/index.php" class="btn btn-secondary">View Analytics</a>';
        $html .= '</div>';
        $html .= '</div>';
        
        $html .= '</div>';
        
        $this->content->text = $html;
        
        return $this->content;
    }
    
    public function applicable_formats() {
        return array('my' => true, 'site-index' => true);
    }
}
