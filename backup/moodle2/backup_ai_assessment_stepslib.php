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
 * Backup structure step for mod_ai_assessment.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Define the complete structure for activity backup.
 */
class backup_ai_assessment_activity_structure_step extends backup_activity_structure_step {
    /**
     * Defines the structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure(): backup_nested_element {
        $userinfo = $this->get_setting_value('userinfo');

        $aiassessment = new backup_nested_element('ai_assessment', ['id'], [
            'course', 'name', 'intro', 'introformat', 'prompt', 'examiner_persona',
            'rubric', 'opening_mode', 'custom_opening', 'provider', 'ending_mode',
            'min_turns', 'max_turns', 'grade', 'gradepass', 'maxattempts',
            'gradingmethod', 'enable_doc_context', 'timecreated', 'timemodified',
        ]);

        $attempts = new backup_nested_element('attempts');
        $attempt  = new backup_nested_element('attempt', ['id'], [
            'userid', 'attemptnumber', 'status', 'turns_count', 'raw_grade',
            'final_grade', 'feedback_summary', 'rubric_breakdown', 'strengths',
            'improvements', 'teacher_override', 'teacher_feedback', 'teacher_id',
            'timecreated', 'timemodified', 'timecompleted',
        ]);

        $messages = new backup_nested_element('messages');
        $message  = new backup_nested_element('message', ['id'], [
            'role', 'content', 'tokens', 'timecreated',
        ]);

        // Build tree.
        $aiassessment->add_child($attempts);
        $attempts->add_child($attempt);

        $attempt->add_child($messages);
        $messages->add_child($message);

        // Sources.
        $aiassessment->set_source_table('ai_assessment', ['id' => backup::VAR_ACTIVITYID]);

        if ($userinfo) {
            $attempt->set_source_table('ai_assessment_attempts', ['assessmentid' => backup::VAR_PARENTID]);
            $message->set_source_table('ai_assessment_messages', ['attemptid' => backup::VAR_PARENTID]);
        }

        // Annotations.
        $attempt->annotate_ids('user', 'userid');
        $attempt->annotate_ids('user', 'teacher_id');

        $aiassessment->annotate_files('mod_ai_assessment', 'intro', null);
        $aiassessment->annotate_files('mod_ai_assessment', 'reference_files', null);

        return $this->prepare_activity_structure($aiassessment);
    }
}
