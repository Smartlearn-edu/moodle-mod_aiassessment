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

/**
 * External API service for teachers to override student assessment grade and feedback.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class override_grade extends external_api {
    /**
     * Parameter definition.
     *
     * @return external_function_parameters
     */
    public static function override_grade_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid'      => new external_value(PARAM_INT, 'Course module ID'),
            'attemptid' => new external_value(PARAM_INT, 'Assessment attempt ID'),
            'grade'     => new external_value(PARAM_FLOAT, 'Adjusted grade value'),
            'feedback'  => new external_value(PARAM_RAW, 'Teacher feedback notes', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Executes the override_grade service.
     *
     * @param int $cmid Course module ID.
     * @param int $attemptid Attempt ID.
     * @param float $grade Adjusted grade.
     * @param string $feedback Feedback.
     * @return array Response structure.
     */
    public static function override_grade(int $cmid, int $attemptid, float $grade, string $feedback = ''): array {
        global $DB, $USER, $CFG;
        require_once($CFG->dirroot . '/mod/aiassessment/lib.php');

        $params = self::validate_parameters(self::override_grade_parameters(), [
            'cmid'      => $cmid,
            'attemptid' => $attemptid,
            'grade'     => $grade,
            'feedback'  => $feedback,
        ]);

        [$course, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'aiassessment');
        $context = \context_module::instance($cm->id);
        self::validate_context($context);

        require_capability('mod/aiassessment:grade', $context);

        $assessment = $DB->get_record('aiassessment', ['id' => $cm->instance], '*', MUST_EXIST);
        $attempt = $DB->get_record('aiassessment_attempts', [
            'id'           => $params['attemptid'],
            'assessmentid' => $assessment->id,
        ], '*', MUST_EXIST);

        if ($params['grade'] < 0 || ($assessment->grade > 0 && $params['grade'] > (float)$assessment->grade)) {
            throw new \invalid_parameter_exception(
                get_string('error_invalid_grade_range', 'mod_aiassessment', $assessment->grade)
            );
        }

        $attempt->final_grade      = round($params['grade'], 2);
        $attempt->teacher_override = 1;
        $attempt->teacher_feedback = trim($params['feedback']);
        $attempt->teacher_id       = $USER->id;
        $attempt->timemodified     = time();
        if ($attempt->status !== 'graded') {
            $attempt->status = 'graded';
            $attempt->timecompleted = $attempt->timecompleted ?: time();
        }

        $DB->update_record('aiassessment_attempts', $attempt);

        // Instantly push modified grade to Moodle Gradebook.
        aiassessment_update_grades($assessment, $attempt->userid);

        return [
            'success'     => true,
            'final_grade' => (float)$attempt->final_grade,
            'message'     => get_string('override_success', 'mod_aiassessment'),
        ];
    }

    /**
     * Return structure definition.
     *
     * @return external_single_structure
     */
    public static function override_grade_returns(): external_single_structure {
        return new external_single_structure([
            'success'     => new external_value(PARAM_BOOL, 'Operation success'),
            'final_grade' => new external_value(PARAM_FLOAT, 'Updated final grade'),
            'message'     => new external_value(PARAM_TEXT, 'Status notification message'),
        ]);
    }
}
