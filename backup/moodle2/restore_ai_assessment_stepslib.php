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
 * Restore structure step for mod_ai_assessment.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Structure step to restore one ai_assessment activity.
 */
class restore_ai_assessment_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define the structure of the restore workflow.
     *
     * @return array
     */
    protected function define_structure(): array {
        $paths = [];
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('ai_assessment', '/activity/ai_assessment');
        if ($userinfo) {
            $paths[] = new restore_path_element('ai_assessment_attempt', '/activity/ai_assessment/attempts/attempt');
            $paths[] = new restore_path_element('ai_assessment_message', '/activity/ai_assessment/attempts/attempt/messages/message');
        }

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Process an ai_assessment restore element.
     *
     * @param array $data Restored element data.
     */
    protected function process_ai_assessment(array $data): void {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->course = $this->get_courseid();

        $newitemid = $DB->insert_record('ai_assessment', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Process an attempt restore element.
     *
     * @param array $data Restored attempt data.
     */
    protected function process_ai_assessment_attempt(array $data): void {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;

        $data->assessmentid = $this->get_new_parentid('ai_assessment');
        $data->userid       = $this->get_mappingid('user', $data->userid);

        if (!empty($data->teacher_id)) {
            $data->teacher_id = $this->get_mappingid('user', $data->teacher_id);
        }

        $newitemid = $DB->insert_record('ai_assessment_attempts', $data);
        $this->set_mapping('ai_assessment_attempt', $oldid, $newitemid);
    }

    /**
     * Process a message restore element.
     *
     * @param array $data Restored message data.
     */
    protected function process_ai_assessment_message(array $data): void {
        global $DB;

        $data = (object)$data;

        $data->attemptid = $this->get_new_parentid('ai_assessment_attempt');
        $DB->insert_record('ai_assessment_messages', $data);
    }

    /**
     * Final actions after execution.
     */
    protected function after_execute(): void {
        $this->add_related_files('mod_ai_assessment', 'intro', null);
        $this->add_related_files('mod_ai_assessment', 'reference_files', null);
    }
}
