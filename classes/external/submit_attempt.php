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
 * External API service to manually submit an attempt for evaluation and grading.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submit_attempt extends external_api {
    /**
     * Parameter definition.
     *
     * @return external_function_parameters
     */
    public static function submit_attempt_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid'      => new external_value(PARAM_INT, 'Course module ID'),
            'attemptid' => new external_value(PARAM_INT, 'Assessment attempt ID'),
        ]);
    }

    /**
     * Executes the submit_attempt service.
     *
     * @param int $cmid Course module ID.
     * @param int $attemptid Attempt ID.
     * @return array Response structure.
     */
    public static function submit_attempt(int $cmid, int $attemptid): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::submit_attempt_parameters(), [
            'cmid'      => $cmid,
            'attemptid' => $attemptid,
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

        if (!in_array($attempt->status, ['in_progress', 'grading_failed'], true)) {
            throw new \moodle_exception('error_no_active_attempt', 'mod_aiassessment');
        }

        // Check min turns requirement if in student_submit mode.
        if ($assessment->ending_mode === 'student_submit' && $attempt->turns_count < $assessment->min_turns) {
            throw new \moodle_exception('error_min_turns_not_met', 'mod_aiassessment', '', $assessment->min_turns);
        }

        $gradedattempt = assessment_manager::evaluate_and_grade_attempt($assessment, $attempt, $context->id);
        $evaluationdata = assessment_manager::format_evaluation_data($gradedattempt);

        return [
            'success'         => true,
            'raw_grade'       => (float)$gradedattempt->raw_grade,
            'final_grade'     => (float)$gradedattempt->final_grade,
            'evaluation_json' => json_encode($evaluationdata),
        ];
    }

    /**
     * Return structure definition.
     *
     * @return external_single_structure
     */
    public static function submit_attempt_returns(): external_single_structure {
        return new external_single_structure([
            'success'         => new external_value(PARAM_BOOL, 'Operation success'),
            'raw_grade'       => new external_value(PARAM_FLOAT, 'Raw score percentage'),
            'final_grade'     => new external_value(PARAM_FLOAT, 'Final grade recorded'),
            'evaluation_json' => new external_value(PARAM_RAW, 'Full JSON evaluation report'),
        ]);
    }
}
