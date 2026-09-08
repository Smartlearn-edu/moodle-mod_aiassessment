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

/**
 * Restore task for mod_aiassessment.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/aiassessment/backup/moodle2/restore_aiassessment_stepslib.php');

/**
 * Activity restore task for mod_aiassessment.
 */
class restore_aiassessment_activity_task extends restore_activity_task {
    /**
     * Define (add) particular settings this activity can have.
     */
    protected function define_my_settings(): void {
        // No particular settings.
    }

    /**
     * Define (add) particular steps this activity can have.
     */
    protected function define_my_steps(): void {
        $this->add_step(new restore_aiassessment_activity_structure_step('aiassessment_structure', 'aiassessment.xml'));
    }

    /**
     * Define the contents in the activity that must be processed by the link decoder.
     *
     * @return array
     */
    public static function define_decode_contents(): array {
        return [
            new restore_decode_content('aiassessment', ['intro', 'prompt'], 'aiassessment'),
        ];
    }

    /**
     * Define the decoding rules for links in the activity.
     *
     * @return array
     */
    public static function define_decode_rules(): array {
        $rules = [];
        $rules[] = new restore_decode_rule('AIASSESSMENTVIEWBYID', '/mod/aiassessment/view.php?id=$1', 'course_module');
        return $rules;
    }
}
