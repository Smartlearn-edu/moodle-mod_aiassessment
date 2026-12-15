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
use mod_aiassessment\assessment_manager;

/**
 * External API service to send a student message and receive AI response.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_message extends external_api {
    /**
     * Parameter definition.
     *
     * @return external_function_parameters
     */
    public static function send_message_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid'      => new external_value(PARAM_INT, 'Course module ID'),
            'attemptid' => new external_value(PARAM_INT, 'Assessment attempt ID'),
            'message'   => new external_value(PARAM_RAW, 'Message sent by student'),
        ]);
    }

    /**
     * Executes the send_message service.
     *
     * @param int $cmid Course module ID.
     * @param int $attemptid Attempt ID.
     * @param string $message Student message content.
     * @return array Response structure.
     */
    public static function send_message(int $cmid, int $attemptid, string $message): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::send_message_parameters(), [
            'cmid'      => $cmid,
            'attemptid' => $attemptid,
            'message'   => $message,
        ]);

        [$course, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'aiassessment');
        $context = \context_module::instance($cm->id);
        self::validate_context($context);

        require_capability('mod/aiassessment:submit', $context);

        $assessment = $DB->get_record('aiassessment', ['id' => $cm->instance], '*', MUST_EXIST);
        $attempt = $DB->get_record('aiassessment_attempts', [
            'id'           => $params['attemptid'],
            'assessmentid' => $assessment->id,
        ], '*', MUST_EXIST);

        // Security check: Verify attempt belongs to current user.
        if ((int)$attempt->userid !== (int)$USER->id) {
            throw new \moodle_exception('error_no_active_attempt', 'mod_aiassessment');
        }

        $result = assessment_manager::process_student_message(
            $assessment,
            $attempt,
            $params['message'],
            $context->id
        );

        return [
            'success'          => true,
            'message'          => $result['message'],
            'turns_count'      => $result['turns_count'],
            'min_turns'        => $result['min_turns'],
            'max_turns'        => $result['max_turns'],
            'can_submit'       => $result['can_submit'],
            'is_graded'        => $result['is_graded'],
            'evaluation_json'  => !empty($result['evaluation']) ? json_encode($result['evaluation']) : '',
        ];
    }

    /**
     * Return structure definition.
     *
     * @return external_single_structure
     */
    public static function send_message_returns(): external_single_structure {
        return new external_single_structure([
            'success'         => new external_value(PARAM_BOOL, 'Operation success'),
            'message'         => new external_value(PARAM_RAW, 'AI Examiner response message'),
            'turns_count'     => new external_value(PARAM_INT, 'Current user turns count'),
            'min_turns'       => new external_value(PARAM_INT, 'Minimum turns threshold'),
            'max_turns'       => new external_value(PARAM_INT, 'Maximum turns limit'),
            'can_submit'      => new external_value(PARAM_BOOL, 'Whether student can submit for grading now'),
            'is_graded'       => new external_value(PARAM_BOOL, 'Whether the attempt has transitioned to graded'),
            'evaluation_json' => new external_value(PARAM_RAW, 'JSON encoded evaluation data if graded', VALUE_OPTIONAL),
        ]);
    }
}
