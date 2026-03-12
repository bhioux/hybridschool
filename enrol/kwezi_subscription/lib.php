<?php
/**
 * Kwezi Subscription Enrollment Plugin - Main Library
 *
 * @package    enrol_kwezi_subscription
 * @copyright  2026 Kwezi Learn Platform
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/local/kwezi_core/lib.php');

/**
 * Kwezi subscription enrolment plugin implementation.
 */
class enrol_kwezi_subscription_plugin extends enrol_plugin {
    
    /**
     * Returns optional enrolment information icons.
     *
     * @param array $instances all enrol instances of this type in one course
     * @return array of pix_icon
     */
    public function get_info_icons(array $instances) {
        return array(new pix_icon('icon', get_string('pluginname', 'enrol_kwezi_subscription'), 'enrol_kwezi_subscription'));
    }

    /**
     * Returns true if the plugin allows manual enrolment.
     *
     * @param stdClass $instance course enrol instance
     * @return bool - true means user with 'enrol/kwezi_subscription:enrol' capability may enrol others freely
     */
    public function allow_enrol(stdClass $instance) {
        return true;
    }

    /**
     * Returns true if the plugin allows manual unenrolment of all users.
     *
     * @param stdClass $instance course enrol instance
     * @return bool - true means user with 'enrol/kwezi_subscription:unenrol' may unenrol others freely
     */
    public function allow_unenrol(stdClass $instance) {
        return true;
    }

    /**
     * Returns true if the plugin allows manual unenrolment of a specific user.
     *
     * @param stdClass $instance course enrol instance
     * @param stdClass $ue record from user_enrolments table
     * @return bool - true means user with 'enrol/kwezi_subscription:unenrol' may unenrol this user
     */
    public function allow_unenrol_user(stdClass $instance, stdClass $ue) {
        return true;
    }

    /**
     * Returns true if the plugin allows manual changes in user_enrolments table.
     *
     * @param stdClass $instance course enrol instance
     * @return bool - true means user with 'enrol/kwezi_subscription:manage' may change enrolment status
     */
    public function allow_manage(stdClass $instance) {
        return true;
    }

    /**
     * Returns true if the current user can add a new instance in this course.
     *
     * @param int $courseid
     * @return bool
     */
    public function can_add_instance($courseid) {
        $context = context_course::instance($courseid, MUST_EXIST);
        return has_capability('moodle/course:enrolconfig', $context);
    }

    /**
     * Enrol user based on subscription status
     *
     * @param stdClass $instance
     * @param int $userid
     * @param int $roleid optional role id
     * @param int $timestart 0 means unknown
     * @param int $timeend 0 means forever
     * @param int $status default to ENROL_USER_ACTIVE for new enrolments
     * @return int enrolment id
     */
    public function enrol_user(stdClass $instance, $userid, $roleid = null, $timestart = 0, $timeend = 0, $status = null) {
        global $DB;

        // Get course category
        $course = $DB->get_record('course', array('id' => $instance->courseid), '*', MUST_EXIST);
        
        // Check if user has active subscription for this category
        if (!kwezi_has_active_subscription($userid, $course->category)) {
            throw new moodle_exception('noactivesubscription', 'enrol_kwezi_subscription');
        }

        // Get subscription to set enrolment end time
        $subscription = $DB->get_record_sql(
            "SELECT * FROM {kwezi_student_subscriptions} 
             WHERE user_id = :userid 
             AND category_id = :categoryid 
             AND status = 'active' 
             ORDER BY end_date DESC 
             LIMIT 1",
            ['userid' => $userid, 'categoryid' => $course->category]
        );

        // Set enrolment end time to subscription end time
        if ($subscription) {
            $timeend = $subscription->end_date;
        }

        return parent::enrol_user($instance, $userid, $roleid, $timestart, $timeend, $status);
    }

    /**
     * Check if user can self-enrol based on subscription
     *
     * @param stdClass $instance enrolment instance
     * @param bool $checkuserenrolment if true will check if user enrolment is inactive
     * @return bool|string true if successful, else error message or false
     */
    public function can_self_enrol(stdClass $instance, $checkuserenrolment = true) {
        global $USER, $DB;

        // Get course category
        $course = $DB->get_record('course', array('id' => $instance->courseid), '*', MUST_EXIST);
        
        // Check if user has active subscription for this category
        if (!kwezi_has_active_subscription($USER->id, $course->category)) {
            return get_string('noactivesubscription', 'enrol_kwezi_subscription');
        }

        if ($checkuserenrolment) {
            if ($this->get_user_enrolment_actions($instance, $USER->id)) {
                return get_string('canntenrol', 'enrol_kwezi_subscription');
            }
        }

        return true;
    }

    /**
     * Sync all enrolments based on subscription status
     * This is called by cron
     *
     * @param progress_trace $trace
     * @param int $courseid one course, empty mean all
     * @return int 0 means ok, 1 means error, 2 means plugin disabled
     */
    public function sync(progress_trace $trace, $courseid = null) {
        global $DB;

        // Get all active enrolments with this method
        $sql = "SELECT ue.*, e.courseid, c.category
                FROM {user_enrolments} ue
                JOIN {enrol} e ON e.id = ue.enrolid
                JOIN {course} c ON c.id = e.courseid
                WHERE e.enrol = 'kwezi_subscription'
                AND ue.status = :active";
        
        $params = ['active' => ENROL_USER_ACTIVE];
        
        if ($courseid) {
            $sql .= " AND e.courseid = :courseid";
            $params['courseid'] = $courseid;
        }

        $enrolments = $DB->get_recordset_sql($sql, $params);
        
        $unenrolled = 0;
        foreach ($enrolments as $enrolment) {
            // Check if subscription is still active
            if (!kwezi_has_active_subscription($enrolment->userid, $enrolment->category)) {
                // Suspend enrolment
                $this->update_user_enrol($enrolment->enrolid, $enrolment->userid, ENROL_USER_SUSPENDED);
                $trace->output("Suspended user {$enrolment->userid} from course {$enrolment->courseid} - subscription expired");
                $unenrolled++;
            }
        }
        $enrolments->close();

        $trace->output("Suspended {$unenrolled} enrolments due to expired subscriptions");
        $trace->finished();

        return 0;
    }

    /**
     * Gets an array of the user enrolment actions.
     *
     * @param course_enrolment_manager $manager
     * @param stdClass $ue A user enrolment object
     * @return array An array of user_enrolment_actions
     */
    public function get_user_enrolment_actions(course_enrolment_manager $manager, $ue) {
        $actions = array();
        $context = $manager->get_context();
        $instance = $ue->enrolmentinstance;
        $params = $manager->get_moodlepage()->url->params();
        $params['ue'] = $ue->id;
        
        if ($this->allow_unenrol_user($instance, $ue) && has_capability("enrol/kwezi_subscription:unenrol", $context)) {
            $url = new moodle_url('/enrol/unenroluser.php', $params);
            $actions[] = new user_enrolment_action(new pix_icon('t/delete', ''), get_string('unenrol', 'enrol'), $url, array('class'=>'unenrollink', 'rel'=>$ue->id));
        }
        
        if ($this->allow_manage($instance) && has_capability("enrol/kwezi_subscription:manage", $context)) {
            $url = new moodle_url('/enrol/editenrolment.php', $params);
            $actions[] = new user_enrolment_action(new pix_icon('t/edit', ''), get_string('edit'), $url, array('class'=>'editenrollink', 'rel'=>$ue->id));
        }
        
        return $actions;
    }

    /**
     * Restore instance and map settings.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $course
     * @param int $oldid
     */
    public function restore_instance(restore_enrolments_structure_step $step, stdClass $data, $course, $oldid) {
        global $DB;

        if (!$step->get_task()->get_target() == backup::TARGET_NEW_COURSE) {
            // Do not restore if course already exists
            if ($DB->record_exists('enrol', array('courseid'=>$course->id, 'enrol'=>'kwezi_subscription'))) {
                $step->set_mapping('enrol', $oldid, 0);
                return;
            }
        }

        $instance = $DB->get_record('enrol', array('courseid'=>$course->id, 'enrol'=>'kwezi_subscription'));
        if ($instance) {
            $instanceid = $instance->id;
        } else {
            $instanceid = $this->add_instance($course);
        }
        $step->set_mapping('enrol', $oldid, $instanceid);
    }

    /**
     * Restore user enrolment.
     *
     * @param restore_enrolments_structure_step $step
     * @param stdClass $data
     * @param stdClass $instance
     * @param int $userid
     * @param int $oldinstancestatus
     */
    public function restore_user_enrolment(restore_enrolments_structure_step $step, $data, $instance, $userid, $oldinstancestatus) {
        global $DB;

        // Only restore if user has active subscription
        $course = $DB->get_record('course', array('id' => $instance->courseid), '*', MUST_EXIST);
        
        if (kwezi_has_active_subscription($userid, $course->category)) {
            $this->enrol_user($instance, $userid, null, $data->timestart, $data->timeend, $data->status);
        }
    }
}

/**
 * Indicate API features that the enrol plugin supports.
 *
 * @param string $feature
 * @return mixed True if yes (some features may use other values)
 */
function enrol_kwezi_subscription_supports($feature) {
    switch($feature) {
        case ENROL_RESTORE_TYPE:
            return ENROL_RESTORE_EXACT;
        default:
            return null;
    }
}
