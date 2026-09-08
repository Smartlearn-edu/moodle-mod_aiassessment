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
 * Activity settings form for mod_ai_assessment.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Module settings form.
 */
class mod_ai_assessment_mod_form extends moodleform_mod {
    /**
     * Defines the form elements.
     */
    public function definition(): void {
        global $CFG;

        $mform = $this->_form;

        // -------------------------------------------------------------------------------
        // Section: General Settings.
        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements();

        // -------------------------------------------------------------------------------
        // Section: Assessment Prompt & AI Persona.
        $mform->addElement('header', 'prompt_settings', get_string('prompt_settings', 'mod_ai_assessment'));

        $mform->addElement('textarea', 'prompt', get_string('prompt', 'mod_ai_assessment'), ['rows' => 6, 'cols' => 60]);
        $mform->setType('prompt', PARAM_RAW);
        $mform->addRule('prompt', null, 'required', null, 'client');
        $mform->addHelpButton('prompt', 'prompt', 'mod_ai_assessment');

        $mform->addElement('textarea', 'examiner_persona', get_string('examiner_persona', 'mod_ai_assessment'), ['rows' => 4, 'cols' => 60]);
        $mform->setType('examiner_persona', PARAM_RAW);
        $mform->addHelpButton('examiner_persona', 'examiner_persona', 'mod_ai_assessment');
        $mform->setDefault('examiner_persona', 'You are an academic examiner conducting an oral exam (viva voce). Your tone is encouraging yet rigorous. Ask probing questions one at a time. Challenge assumptions politely and verify depth of understanding.');

        $mform->addElement('textarea', 'rubric', get_string('rubric', 'mod_ai_assessment'), ['rows' => 6, 'cols' => 60]);
        $mform->setType('rubric', PARAM_RAW);
        $mform->addRule('rubric', null, 'required', null, 'client');
        $mform->addHelpButton('rubric', 'rubric', 'mod_ai_assessment');
        $mform->setDefault('rubric', "1. Conceptual Understanding (40%): Demonstrates accurate knowledge of core concepts.\n2. Critical Thinking & Reasoning (30%): Analyzes problems logically and justifies assertions.\n3. Application & Synthesis (30%): Relates principles to real-world scenarios or concrete examples.");

        $openingoptions = [
            'ai_generated' => get_string('opening_ai_generated', 'mod_ai_assessment'),
            'custom'       => get_string('opening_custom', 'mod_ai_assessment'),
        ];
        $mform->addElement('select', 'opening_mode', get_string('opening_mode', 'mod_ai_assessment'), $openingoptions);
        $mform->setDefault('opening_mode', 'ai_generated');
        $mform->addHelpButton('opening_mode', 'opening_mode', 'mod_ai_assessment');

        $mform->addElement('textarea', 'custom_opening', get_string('custom_opening', 'mod_ai_assessment'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('custom_opening', PARAM_TEXT);
        $mform->addHelpButton('custom_opening', 'custom_opening', 'mod_ai_assessment');
        $mform->hideIf('custom_opening', 'opening_mode', 'neq', 'custom');

        // -------------------------------------------------------------------------------
        // Section: Dialogue Flow & Ending Rules.
        $mform->addElement('header', 'dialogue_flow_settings', get_string('dialogue_flow_settings', 'mod_ai_assessment'));

        $defaultending = get_config('mod_ai_assessment', 'default_ending_mode') ?: 'student_submit';
        $endingoptions = [
            'student_submit' => get_string('ending_student_submit', 'mod_ai_assessment'),
            'fixed_turns'    => get_string('ending_fixed_turns', 'mod_ai_assessment'),
            'ai_driven'      => get_string('ending_ai_driven', 'mod_ai_assessment'),
        ];
        $mform->addElement('select', 'ending_mode', get_string('ending_mode', 'mod_ai_assessment'), $endingoptions);
        $mform->setDefault('ending_mode', $defaultending);
        $mform->addHelpButton('ending_mode', 'ending_mode', 'mod_ai_assessment');

        $defaultmin = (int)(get_config('mod_ai_assessment', 'default_min_turns') ?: 3);
        $mform->addElement('text', 'min_turns', get_string('min_turns', 'mod_ai_assessment'), ['size' => 4]);
        $mform->setType('min_turns', PARAM_INT);
        $mform->setDefault('min_turns', $defaultmin);
        $mform->addHelpButton('min_turns', 'min_turns', 'mod_ai_assessment');
        $mform->hideIf('min_turns', 'ending_mode', 'eq', 'fixed_turns');

        $defaultmax = (int)(get_config('mod_ai_assessment', 'default_max_turns') ?: 8);
        $mform->addElement('text', 'max_turns', get_string('max_turns', 'mod_ai_assessment'), ['size' => 4]);
        $mform->setType('max_turns', PARAM_INT);
        $mform->setDefault('max_turns', $defaultmax);
        $mform->addHelpButton('max_turns', 'max_turns', 'mod_ai_assessment');

        // -------------------------------------------------------------------------------
        // Section: Reference Material & Documents (PDF / DOCX).
        $mform->addElement('header', 'document_settings', get_string('document_settings', 'mod_ai_assessment'));

        $filemanageroptions = [
            'subdirs'        => 0,
            'maxbytes'       => 20 * 1024 * 1024,
            'maxfiles'       => 1,
            'accepted_types' => ['.pdf', '.docx', '.txt'],
        ];
        $mform->addElement('filemanager', 'reference_files', get_string('reference_files', 'mod_ai_assessment'), null, $filemanageroptions);
        $mform->addHelpButton('reference_files', 'reference_files', 'mod_ai_assessment');

        $mform->addElement('advcheckbox', 'enable_doc_context', get_string('enable_doc_context', 'mod_ai_assessment'));
        $mform->setDefault('enable_doc_context', 1);
        $mform->addHelpButton('enable_doc_context', 'enable_doc_context', 'mod_ai_assessment');

        // -------------------------------------------------------------------------------
        // Section: Attempts & Grading Method.
        $mform->addElement('header', 'attempts_settings', get_string('attempts_settings', 'mod_ai_assessment'));

        $attemptoptions = [
            0 => get_string('unlimited', 'mod_ai_assessment'),
            1 => '1',
            2 => '2',
            3 => '3',
            5 => '5',
            10 => '10',
        ];
        $mform->addElement('select', 'maxattempts', get_string('maxattempts', 'mod_ai_assessment'), $attemptoptions);
        $mform->setDefault('maxattempts', 1);
        $mform->addHelpButton('maxattempts', 'maxattempts', 'mod_ai_assessment');

        $gradingoptions = [
            'highest' => get_string('gradingmethod_highest', 'mod_ai_assessment'),
            'latest'  => get_string('gradingmethod_latest', 'mod_ai_assessment'),
            'average' => get_string('gradingmethod_average', 'mod_ai_assessment'),
        ];
        $mform->addElement('select', 'gradingmethod', get_string('gradingmethod', 'mod_ai_assessment'), $gradingoptions);
        $mform->setDefault('gradingmethod', 'highest');
        $mform->addHelpButton('gradingmethod', 'gradingmethod', 'mod_ai_assessment');
        $mform->hideIf('gradingmethod', 'maxattempts', 'eq', 1);

        // -------------------------------------------------------------------------------
        // Standard Moodle elements: Grade, Common module settings, Completion.
        $this->standard_grading_coursemodule_elements();
        $this->standard_coursemodule_elements();

        // -------------------------------------------------------------------------------
        // Action Buttons.
        $this->add_action_buttons();
    }

    /**
     * Prepares data before loading into the form.
     *
     * @param array $defaultvalues Array of default values
     */
    public function data_preprocessing(&$defaultvalues): void {
        if ($this->current && !empty($this->current->id)) {
            $draftitemid = file_get_submitted_draft_itemid('reference_files');
            file_prepare_draft_area(
                $draftitemid,
                $this->context->id,
                'mod_ai_assessment',
                'reference_files',
                0,
                ['subdirs' => 0, 'maxfiles' => 1]
            );
            $defaultvalues['reference_files'] = $draftitemid;
        }
    }

    /**
     * Form validation.
     *
     * @param array $data Form data submitted
     * @param array $files Uploaded files
     * @return array Errors array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        $minturns = isset($data['min_turns']) ? (int)$data['min_turns'] : 0;
        $maxturns = isset($data['max_turns']) ? (int)$data['max_turns'] : 0;

        if ($maxturns <= 0) {
            $errors['max_turns'] = get_string('err_numeric', 'form');
        }

        if ($data['ending_mode'] !== 'fixed_turns' && $minturns > $maxturns) {
            $errors['min_turns'] = get_string('error_min_turns_not_met', 'mod_ai_assessment', $maxturns);
        }

        return $errors;
    }
}
