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

namespace mod_aiassessment\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;
use core_external\external_multiple_structure;
use mod_aiassessment\assessment_manager;

/**
 * External API service to retrieve attempt state and message history.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_attempt_data extends external_api {
    /**
     * Parameter definition.
     *
     * @return external_function_parameters
     */
    public static function get_attempt_data_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid'      => new external_value(PARAM_INT, 'Course module ID'),
            'attemptid' => new external_value(PARAM_INT, 'Assessment attempt ID'),
        ]);
    }

    /**
     * Executes the get_attempt_data service.
     *
     * @param int $cmid Course module ID.
     * @param int $attemptid Attempt ID.
     * @return array Response structure.
     */
    public static function get_attempt_data(int $cmid, int $attemptid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::get_attempt_data_parameters(), [
            'cmid'      => $cmid,
            'attemptid' => $attemptid,
        ]);

        [$course, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'aiassessment');
        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/aiassessment:view', $context);

        $assessment = $DB->get_record('aiassessment', ['id' => $cm->instance], '*', MUST_EXIST);
        $attempt = $DB->get_record('aiassessment_attempts', [
            'id'           => $params['attemptid'],
            'assessmentid' => $assessment->id,
        ], '*', MUST_EXIST);

        // Security check: Must be owner or teacher with grade capability.
        $canviewany = has_capability('mod/aiassessment:grade', $context);
        if ((int)$attempt->userid !== (int)$USER->id && !$canviewany) {
            throw new \moodle_exception('error_no_active_attempt', 'mod_aiassessment');
        }

        $messages = $DB->get_records('aiassessment_messages', ['attemptid' => $attempt->id], 'timecreated ASC');
        $messagelist = [];
        foreach ($messages as $m) {
            $messagelist[] = [
                'id'          => (int)$m->id,
                'role'        => $m->role,
                'content'     => $m->content,
                'timecreated' => (int)$m->timecreated,
            ];
        }

        $cansubmit = false;
        if ($assessment->ending_mode === 'student_submit') {
            $cansubmit = ($attempt->turns_count >= $assessment->min_turns);
        }

        $evaluationjson = '';
        if ($attempt->status === 'graded') {
            $evaluationjson = json_encode(assessment_manager::format_evaluation_data($attempt));
        }

        return [
            'success'         => true,
            'attemptid'       => (int)$attempt->id,
            'attemptnumber'   => (int)$attempt->attemptnumber,
            'status'          => $attempt->status,
            'turns_count'     => (int)$attempt->turns_count,
            'min_turns'       => (int)$assessment->min_turns,
            'max_turns'       => (int)$assessment->max_turns,
            'can_submit'      => $cansubmit,
            'is_graded'       => ($attempt->status === 'graded'),
            'messages'        => $messagelist,
            'evaluation_json' => $evaluationjson,
        ];
    }

    /**
     * Return structure definition.
     *
     * @return external_single_structure
     */
    public static function get_attempt_data_returns(): external_single_structure {
        return new external_single_structure([
            'success'         => new external_value(PARAM_BOOL, 'Operation success'),
            'attemptid'       => new external_value(PARAM_INT, 'Attempt ID'),
            'attemptnumber'   => new external_value(PARAM_INT, 'Attempt number'),
            'status'          => new external_value(PARAM_ALPHANUMEXT, 'Status string'),
            'turns_count'     => new external_value(PARAM_INT, 'Current turns count'),
            'min_turns'       => new external_value(PARAM_INT, 'Min turns required'),
            'max_turns'       => new external_value(PARAM_INT, 'Max turns allowed'),
            'can_submit'      => new external_value(PARAM_BOOL, 'Can submit now'),
            'is_graded'       => new external_value(PARAM_BOOL, 'Is graded flag'),
            'messages'        => new external_multiple_structure(
                new external_single_structure([
                    'id'          => new external_value(PARAM_INT, 'Message ID'),
                    'role'        => new external_value(PARAM_ALPHA, 'Role: assistant or user'),
                    'content'     => new external_value(PARAM_RAW, 'Message body'),
                    'timecreated' => new external_value(PARAM_INT, 'Timestamp'),
                ]),
                'Conversation history messages'
            ),
            'evaluation_json' => new external_value(PARAM_RAW, 'Evaluation JSON report if graded', VALUE_OPTIONAL),
        ]);
    }
}
