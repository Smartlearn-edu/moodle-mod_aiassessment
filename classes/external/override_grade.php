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

namespace mod_ai_assessment\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_single_structure;

/**
 * External API service for teachers to override student assessment grade and feedback.
 *
 * @package     mod_ai_assessment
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
        require_once($CFG->dirroot . '/mod/ai_assessment/lib.php');

        $params = self::validate_parameters(self::override_grade_parameters(), [
            'cmid'      => $cmid,
            'attemptid' => $attemptid,
            'grade'     => $grade,
            'feedback'  => $feedback,
        ]);

        [$course, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'ai_assessment');
        $context = \context_module::instance($cm->id);
        self::validate_context($context);

        require_capability('mod/ai_assessment:grade', $context);

        $assessment = $DB->get_record('ai_assessment', ['id' => $cm->instance], '*', MUST_EXIST);
        $attempt = $DB->get_record('ai_assessment_attempts', ['id' => $params['attemptid']], '*', MUST_EXIST);

        $attempt->final_grade      = round($params['grade'], 2);
        $attempt->teacher_override = 1;
        $attempt->teacher_feedback = trim($params['feedback']);
        $attempt->teacher_id       = $USER->id;
        $attempt->timemodified     = time();

        $DB->update_record('ai_assessment_attempts', $attempt);

        // Instantly push modified grade to Moodle Gradebook.
        ai_assessment_update_grades($assessment, $attempt->userid);

        return [
            'success'     => true,
            'final_grade' => (float)$attempt->final_grade,
            'message'     => get_string('override_success', 'mod_ai_assessment'),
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
