<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_ai_assessment\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\local\request\transform;

/**
 * Privacy Subsystem for mod_ai_assessment.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\core_userlist_provider, \core_privacy\local\request\plugin\provider {
    /**
     * Returns metadata about user data stored by this plugin.
     *
     * @param collection $collection Collection to add metadata to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('ai_assessment_attempts', [
            'userid'           => 'privacy:metadata:ai_assessment_attempts:userid',
            'raw_grade'        => 'privacy:metadata:ai_assessment_attempts:raw_grade',
            'final_grade'      => 'privacy:metadata:ai_assessment_attempts:final_grade',
            'feedback_summary' => 'privacy:metadata:ai_assessment_attempts:feedback_summary',
            'rubric_breakdown' => 'privacy:metadata:ai_assessment_attempts:rubric_breakdown',
        ], 'privacy:metadata:ai_assessment_attempts');

        $collection->add_database_table('ai_assessment_messages', [
            'role'    => 'privacy:metadata:ai_assessment_messages:role',
            'content' => 'privacy:metadata:ai_assessment_messages:content',
        ], 'privacy:metadata:ai_assessment_messages');

        $collection->add_external_location_link(
            'ai_external',
            [
                'student_messages' => 'privacy:metadata:ai_assessment_messages:content',
            ],
            'privacy:metadata:ai_external'
        );

        return $collection;
    }

    /**
     * Get the list of contexts that contain user information for the specified user.
     *
     * @param int $userid User ID.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();

        $sql = "SELECT c.id
                  FROM {context} c
                  JOIN {course_modules} cm ON cm.id = c.instanceid AND c.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {ai_assessment} a ON a.id = cm.instance
                  JOIN {ai_assessment_attempts} att ON att.assessmentid = a.id
                 WHERE att.userid = :userid";

        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname'      => 'ai_assessment',
            'userid'       => $userid,
        ]);

        return $contextlist;
    }

    /**
     * Get the list of users who have data within a context.
     *
     * @param userlist $userlist The userlist to add to.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $sql = "SELECT att.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {ai_assessment} a ON a.id = cm.instance
                  JOIN {ai_assessment_attempts} att ON att.assessmentid = a.id
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, [
            'modname' => 'ai_assessment',
            'cmid'    => $context->instanceid,
        ]);
    }

    /**
     * Export all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;

        [$contextsql, $contextparams] = $DB->get_in_or_equal($contextlist->get_contextids(), SQL_PARAMS_NAMED);
        $contextparams['userid'] = $userid;
        $contextparams['contextlevel'] = CONTEXT_MODULE;
        $contextparams['modname'] = 'ai_assessment';

        $sql = "SELECT att.*, c.id AS contextid, a.name AS assessmentname
                  FROM {ai_assessment_attempts} att
                  JOIN {ai_assessment} a ON a.id = att.assessmentid
                  JOIN {course_modules} cm ON cm.instance = a.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} c ON c.instanceid = cm.id AND c.contextlevel = :contextlevel
                 WHERE att.userid = :userid AND c.id $contextsql";

        $attempts = $DB->get_records_sql($sql, $contextparams);
        foreach ($attempts as $attempt) {
            $context = \context::instance_by_id($attempt->contextid);
            $subcontext = [
                get_string('pluginname', 'mod_ai_assessment'),
                get_string('attempt_num', 'mod_ai_assessment') . '_' . $attempt->attemptnumber,
            ];

            $messages = $DB->get_records('ai_assessment_messages', ['attemptid' => $attempt->id], 'timecreated ASC');
            $exportedmessages = [];
            foreach ($messages as $m) {
                $exportedmessages[] = [
                    'role'        => $m->role,
                    'content'     => $m->content,
                    'timecreated' => transform::datetime($m->timecreated),
                ];
            }

            $data = (object)[
                'assessmentname'   => $attempt->assessmentname,
                'attemptnumber'    => $attempt->attemptnumber,
                'status'           => $attempt->status,
                'raw_grade'        => $attempt->raw_grade,
                'final_grade'      => $attempt->final_grade,
                'feedback_summary' => $attempt->feedback_summary,
                'rubric_breakdown' => $attempt->rubric_breakdown,
                'timecreated'      => transform::datetime($attempt->timecreated),
                'timecompleted'    => transform::datetime($attempt->timecompleted),
                'messages'         => $exportedmessages,
            ];

            writer::with_context($context)->export_data($subcontext, $data);
        }
    }

    /**
     * Delete all data for all users in the specified context.
     *
     * @param \context $context The specific context to delete data for.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $cm = get_coursemodule_from_id('ai_assessment', $context->instanceid);
        if (!$cm) {
            return;
        }

        $attempts = $DB->get_records('ai_assessment_attempts', ['assessmentid' => $cm->instance], '', 'id');
        if (!empty($attempts)) {
            $attemptids = array_keys($attempts);
            [$insql, $params] = $DB->get_in_or_equal($attemptids);
            $DB->delete_records_select('ai_assessment_messages', "attemptid $insql", $params);
            $DB->delete_records_select('ai_assessment_attempts', "id $insql", $params);
        }
    }

    /**
     * Delete all user data for the specified user, in the specified contexts.
     *
     * @param approved_contextlist $contextlist Contexts and user to delete data for.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        if (empty($contextlist->count())) {
            return;
        }

        $userid = $contextlist->get_user()->id;

        [$contextsql, $contextparams] = $DB->get_in_or_equal($contextlist->get_contextids(), SQL_PARAMS_NAMED);
        $contextparams['userid'] = $userid;
        $contextparams['contextlevel'] = CONTEXT_MODULE;
        $contextparams['modname'] = 'ai_assessment';

        $sql = "SELECT att.id
                  FROM {ai_assessment_attempts} att
                  JOIN {ai_assessment} a ON a.id = att.assessmentid
                  JOIN {course_modules} cm ON cm.instance = a.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} c ON c.instanceid = cm.id AND c.contextlevel = :contextlevel
                 WHERE att.userid = :userid AND c.id $contextsql";

        $attempts = $DB->get_records_sql($sql, $contextparams);
        if (!empty($attempts)) {
            $attemptids = array_keys($attempts);
            [$insql, $params] = $DB->get_in_or_equal($attemptids);
            $DB->delete_records_select('ai_assessment_messages', "attemptid $insql", $params);
            $DB->delete_records_select('ai_assessment_attempts', "id $insql", $params);
        }
    }

    /**
     * Delete multiple users within a single context.
     *
     * @param approved_userlist $userlist List of approved users in context.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;

        $context = $userlist->get_context();
        if ($context->contextlevel != CONTEXT_MODULE) {
            return;
        }

        $userids = $userlist->get_userids();
        if (empty($userids)) {
            return;
        }

        $cm = get_coursemodule_from_id('ai_assessment', $context->instanceid);
        if (!$cm) {
            return;
        }

        [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $userparams['assessmentid'] = $cm->instance;

        $sql = "SELECT id FROM {ai_assessment_attempts} WHERE assessmentid = :assessmentid AND userid $usersql";
        $attempts = $DB->get_records_sql($sql, $userparams);

        if (!empty($attempts)) {
            $attemptids = array_keys($attempts);
            [$insql, $params] = $DB->get_in_or_equal($attemptids);
            $DB->delete_records_select('ai_assessment_messages', "attemptid $insql", $params);
            $DB->delete_records_select('ai_assessment_attempts', "id $insql", $params);
        }
    }
}
