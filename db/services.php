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
 * Web service function definitions for mod_ai_assessment.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_ai_assessment_send_message' => [
        'classname'   => 'mod_ai_assessment\external\send_message',
        'methodname'  => 'send_message',
        'description' => 'Send a student message in an active assessment dialogue and receive AI examiner reply',
        'type'        => 'write',
        'ajax'        => true,
    ],
    'mod_ai_assessment_submit_attempt' => [
        'classname'   => 'mod_ai_assessment\external\submit_attempt',
        'methodname'  => 'submit_attempt',
        'description' => 'Submit an assessment attempt for automated rubric evaluation and grading',
        'type'        => 'write',
        'ajax'        => true,
    ],
    'mod_ai_assessment_get_attempt_data' => [
        'classname'   => 'mod_ai_assessment\external\get_attempt_data',
        'methodname'  => 'get_attempt_data',
        'description' => 'Retrieve message history and evaluation status for an attempt',
        'type'        => 'read',
        'ajax'        => true,
    ],
    'mod_ai_assessment_override_grade' => [
        'classname'   => 'mod_ai_assessment\external\override_grade',
        'methodname'  => 'override_grade',
        'description' => 'Teacher override of student assessment grade and feedback',
        'type'        => 'write',
        'ajax'        => true,
    ],
];
