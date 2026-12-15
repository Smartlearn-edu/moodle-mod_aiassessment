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

namespace mod_aiassessment\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\local\request\transform;

/**
 * Privacy Subsystem for mod_aiassessment.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Returns metadata about user data stored by this plugin.
     *
     * @param collection $collection Collection to add metadata to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('aiassessment_attempts', [
            'userid'           => 'privacy:metadata:aiassessment_attempts:userid',
            'raw_grade'        => 'privacy:metadata:aiassessment_attempts:raw_grade',
            'final_grade'      => 'privacy:metadata:aiassessment_attempts:final_grade',
            'feedback_summary' => 'privacy:metadata:aiassessment_attempts:feedback_summary',
            'rubric_breakdown' => 'privacy:metadata:aiassessment_attempts:rubric_breakdown',
            'strengths'        => 'privacy:metadata:aiassessment_attempts:strengths',
            'improvements'     => 'privacy:metadata:aiassessment_attempts:improvements',
            'teacher_id'       => 'privacy:metadata:aiassessment_attempts:teacher_id',
            'teacher_feedback' => 'privacy:metadata:aiassessment_attempts:teacher_feedback',
            'timecompleted'    => 'privacy:metadata:aiassessment_attempts:timecompleted',
        ], 'privacy:metadata:aiassessment_attempts');

        $collection->add_database_table('aiassessment_messages', [
            'role'    => 'privacy:metadata:aiassessment_messages:role',
            'content' => 'privacy:metadata:aiassessment_messages:content',
        ], 'privacy:metadata:aiassessment_messages');

        $collection->add_external_location_link(
            'ai_external',
            [
                'student_messages' => 'privacy:metadata:aiassessment_messages:content',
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
                  JOIN {aiassessment} a ON a.id = cm.instance
                  JOIN {aiassessment_attempts} att ON att.assessmentid = a.id
                 WHERE att.userid = :userid OR att.teacher_id = :teacherid";

        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname'      => 'aiassessment',
            'userid'       => $userid,
            'teacherid'    => $userid,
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
                  JOIN {aiassessment} a ON a.id = cm.instance
                  JOIN {aiassessment_attempts} att ON att.assessmentid = a.id
                 WHERE cm.id = :cmid";

        $userlist->add_from_sql('userid', $sql, [
            'modname' => 'aiassessment',
            'cmid'    => $context->instanceid,
        ]);

        $teachersql = "SELECT att.teacher_id
                         FROM {course_modules} cm
                         JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                         JOIN {aiassessment} a ON a.id = cm.instance
                         JOIN {aiassessment_attempts} att ON att.assessmentid = a.id
                        WHERE cm.id = :cmid AND att.teacher_id IS NOT NULL";

        $userlist->add_from_sql('teacher_id', $teachersql, [
            'modname' => 'aiassessment',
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
        $contextparams['modname'] = 'aiassessment';

        $sql = "SELECT att.*, c.id AS contextid, a.name AS assessmentname
                  FROM {aiassessment_attempts} att
                  JOIN {aiassessment} a ON a.id = att.assessmentid
                  JOIN {course_modules} cm ON cm.instance = a.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} c ON c.instanceid = cm.id AND c.contextlevel = :contextlevel
                 WHERE att.userid = :userid AND c.id $contextsql";

        $attempts = $DB->get_records_sql($sql, $contextparams);
        if (empty($attempts)) {
            return;
        }

        // Batch-fetch all messages for all exported attempts in a single query.
        $attemptids = array_keys($attempts);
        [$msgsql, $msgparams] = $DB->get_in_or_equal($attemptids, SQL_PARAMS_NAMED);
        $allmessages = $DB->get_records_select(
            'aiassessment_messages',
            "attemptid $msgsql",
            $msgparams,
            'attemptid ASC, timecreated ASC'
        );
        $messagesbyattempt = [];
        foreach ($allmessages as $m) {
            $messagesbyattempt[$m->attemptid][] = $m;
        }

        foreach ($attempts as $attempt) {
            $context = \context::instance_by_id($attempt->contextid);
            $subcontext = [
                get_string('pluginname', 'mod_aiassessment'),
                get_string('attempt_num', 'mod_aiassessment') . '_' . $attempt->attemptnumber,
            ];

            $messages = $messagesbyattempt[$attempt->id] ?? [];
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
                'strengths'        => $attempt->strengths,
                'improvements'     => $attempt->improvements,
                'teacher_feedback' => $attempt->teacher_feedback,
                'timecreated'      => transform::datetime($attempt->timecreated),
                'timecompleted'    => !empty($attempt->timecompleted) ? transform::datetime($attempt->timecompleted) : '',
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

        $cm = get_coursemodule_from_id('aiassessment', $context->instanceid);
        if (!$cm) {
            return;
        }

        $attempts = $DB->get_records('aiassessment_attempts', ['assessmentid' => $cm->instance], '', 'id');
        if (!empty($attempts)) {
            $attemptids = array_keys($attempts);
            [$insql, $params] = $DB->get_in_or_equal($attemptids);
            $DB->delete_records_select('aiassessment_messages', "attemptid $insql", $params);
            $DB->delete_records_select('aiassessment_attempts', "id $insql", $params);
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
        $contextparams['modname'] = 'aiassessment';

        $sql = "SELECT att.id
                  FROM {aiassessment_attempts} att
                  JOIN {aiassessment} a ON a.id = att.assessmentid
                  JOIN {course_modules} cm ON cm.instance = a.id
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {context} c ON c.instanceid = cm.id AND c.contextlevel = :contextlevel
                 WHERE att.userid = :userid AND c.id $contextsql";

        $attempts = $DB->get_records_sql($sql, $contextparams);
        if (!empty($attempts)) {
            $attemptids = array_keys($attempts);
            [$insql, $params] = $DB->get_in_or_equal($attemptids);
            $DB->delete_records_select('aiassessment_messages', "attemptid $insql", $params);
            $DB->delete_records_select('aiassessment_attempts', "id $insql", $params);
        }

        $DB->execute(
            "UPDATE {aiassessment_attempts}
                SET teacher_id = NULL
              WHERE teacher_id = :teacherid
                AND assessmentid IN (
                    SELECT cm.instance
                      FROM {course_modules} cm
                      JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                      JOIN {context} c ON c.instanceid = cm.id AND c.contextlevel = :contextlevel
                     WHERE c.id $contextsql
                )",
            array_merge($contextparams, ['teacherid' => $userid])
        );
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

        $cm = get_coursemodule_from_id('aiassessment', $context->instanceid);
        if (!$cm) {
            return;
        }

        [$usersql, $userparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $userparams['assessmentid'] = $cm->instance;

        $sql = "SELECT id FROM {aiassessment_attempts} WHERE assessmentid = :assessmentid AND userid $usersql";
        $attempts = $DB->get_records_sql($sql, $userparams);

        if (!empty($attempts)) {
            $attemptids = array_keys($attempts);
            [$insql, $params] = $DB->get_in_or_equal($attemptids);
            $DB->delete_records_select('aiassessment_messages', "attemptid $insql", $params);
            $DB->delete_records_select('aiassessment_attempts', "id $insql", $params);
        }

        $DB->execute(
            "UPDATE {aiassessment_attempts}
                SET teacher_id = NULL
              WHERE assessmentid = :assessmentid AND teacher_id $usersql",
            $userparams
        );
    }
}
