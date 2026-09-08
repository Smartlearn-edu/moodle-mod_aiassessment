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
 * Standard Moodle core callbacks for mod_ai_assessment.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/gradelib.php');

/**
 * Indicates API features that the module supports.
 *
 * @param string $feature FEATURE_xx constant for requested feature
 * @return mixed True if module supports feature, false if not, null if doesn't care
 */
function ai_assessment_supports(string $feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return true;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_COMPLETION_HAS_RULES:
            return false;
        case FEATURE_GROUPS:
            return false;
        case FEATURE_GROUPINGS:
            return true;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_ASSESSMENT;
        default:
            return null;
    }
}

/**
 * Adds a new instance of the ai_assessment activity into the database.
 *
 * @param stdClass $data Form data from mod_form.php
 * @param mod_ai_assessment_mod_form|null $mform The form instance
 * @return int The ID of the newly inserted record
 */
function ai_assessment_add_instance(stdClass $data, ?mod_ai_assessment_mod_form $mform = null): int {
    global $DB;

    $data->timecreated = time();
    $data->timemodified = $data->timecreated;

    // Default values if missing.
    $data->min_turns = !empty($data->min_turns) ? (int)$data->min_turns : 3;
    $data->max_turns = !empty($data->max_turns) ? (int)$data->max_turns : 8;
    $data->maxattempts = isset($data->maxattempts) ? (int)$data->maxattempts : 1;
    $data->grade = isset($data->grade) ? (int)$data->grade : 100;
    $data->gradepass = isset($data->gradepass) ? (float)$data->gradepass : 0.00;
    $data->ending_mode = !empty($data->ending_mode) ? $data->ending_mode : 'student_submit';
    $data->opening_mode = !empty($data->opening_mode) ? $data->opening_mode : 'ai_generated';
    $data->gradingmethod = !empty($data->gradingmethod) ? $data->gradingmethod : 'highest';
    $data->enable_doc_context = !empty($data->enable_doc_context) ? 1 : 0;

    $id = $DB->insert_record('ai_assessment', $data);
    $data->id = $id;

    // Save attached reference documents if uploaded.
    if ($mform && !empty($data->reference_files)) {
        $context = context_module::instance($data->coursemodule);
        file_save_draft_area_files(
            $data->reference_files,
            $context->id,
            'mod_ai_assessment',
            'reference_files',
            0,
            ['subdirs' => 0, 'maxfiles' => 1]
        );
    }

    ai_assessment_grade_item_update($data);

    return $id;
}

/**
 * Updates an existing instance of the ai_assessment activity.
 *
 * @param stdClass $data Form data from mod_form.php
 * @param mod_ai_assessment_mod_form|null $mform The form instance
 * @return bool Always true on success
 */
function ai_assessment_update_instance(stdClass $data, ?mod_ai_assessment_mod_form $mform = null): bool {
    global $DB;

    $data->timemodified = time();
    $data->id = $data->instance;

    $data->min_turns = !empty($data->min_turns) ? (int)$data->min_turns : 3;
    $data->max_turns = !empty($data->max_turns) ? (int)$data->max_turns : 8;
    $data->maxattempts = isset($data->maxattempts) ? (int)$data->maxattempts : 1;
    $data->grade = isset($data->grade) ? (int)$data->grade : 100;
    $data->gradepass = isset($data->gradepass) ? (float)$data->gradepass : 0.00;
    $data->ending_mode = !empty($data->ending_mode) ? $data->ending_mode : 'student_submit';
    $data->opening_mode = !empty($data->opening_mode) ? $data->opening_mode : 'ai_generated';
    $data->gradingmethod = !empty($data->gradingmethod) ? $data->gradingmethod : 'highest';
    $data->enable_doc_context = !empty($data->enable_doc_context) ? 1 : 0;

    $DB->update_record('ai_assessment', $data);

    // Save attached reference documents if uploaded.
    if ($mform && !empty($data->reference_files)) {
        $context = context_module::instance($data->coursemodule);
        file_save_draft_area_files(
            $data->reference_files,
            $context->id,
            'mod_ai_assessment',
            'reference_files',
            0,
            ['subdirs' => 0, 'maxfiles' => 1]
        );
    }

    ai_assessment_grade_item_update($data);
    ai_assessment_update_grades($data);

    return true;
}

/**
 * Deletes an instance of the ai_assessment activity.
 *
 * @param int $id The assessment instance ID
 * @return bool Always true on success
 */
function ai_assessment_delete_instance(int $id): bool {
    global $DB;

    $assessment = $DB->get_record('ai_assessment', ['id' => $id]);
    if (!$assessment) {
        return false;
    }

    // Delete all messages belonging to attempts of this assessment.
    $attempts = $DB->get_records('ai_assessment_attempts', ['assessmentid' => $id], '', 'id');
    if (!empty($attempts)) {
        $attemptids = array_keys($attempts);
        [$insql, $params] = $DB->get_in_or_equal($attemptids);
        $DB->delete_records_select('ai_assessment_messages', "attemptid $insql", $params);
    }

    // Delete attempts.
    $DB->delete_records('ai_assessment_attempts', ['assessmentid' => $id]);

    // Delete attached files.
    $cm = get_coursemodule_from_instance('ai_assessment', $id);
    if ($cm) {
        $context = context_module::instance($cm->id);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_ai_assessment', 'reference_files');
    }

    // Delete grade item.
    ai_assessment_grade_item_delete($assessment);

    // Delete main record.
    $DB->delete_records('ai_assessment', ['id' => $id]);

    return true;
}

/**
 * Create or update the grade item for this activity.
 *
 * @param stdClass $assessment Activity record
 * @param mixed $grades Optional grades array
 * @return int GRADE_UPDATE_OK, GRADE_UPDATE_FAILED, etc.
 */
function ai_assessment_grade_item_update(stdClass $assessment, $grades = null): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $params = [
        'itemname' => $assessment->name,
        'idnumber' => $assessment->cmidnumber ?? '',
    ];

    if ($assessment->grade > 0) {
        $params['gradetype'] = GRADE_TYPE_VALUE;
        $params['grademax']  = $assessment->grade;
        $params['grademin']  = 0;
    } else if ($assessment->grade < 0) {
        $params['gradetype'] = GRADE_TYPE_SCALE;
        $params['scaleid']   = -$assessment->grade;
    } else {
        $params['gradetype'] = GRADE_TYPE_NONE;
    }

    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }

    return grade_update(
        'mod/ai_assessment',
        $assessment->course,
        'mod',
        'ai_assessment',
        $assessment->id,
        0,
        $grades,
        $params
    );
}

/**
 * Delete grade item for given activity.
 *
 * @param stdClass $assessment Activity record
 * @return int
 */
function ai_assessment_grade_item_delete(stdClass $assessment): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    return grade_update(
        'mod/ai_assessment',
        $assessment->course,
        'mod',
        'ai_assessment',
        $assessment->id,
        0,
        null,
        ['deleted' => 1]
    );
}

/**
 * Update activity grades in the gradebook.
 *
 * @param stdClass $assessment Activity record
 * @param int $userid Specific user or 0 for all
 * @param bool $nullifnone If true, set grade to null when user has no attempts
 */
function ai_assessment_update_grades(stdClass $assessment, int $userid = 0, bool $nullifnone = true): void {
    global $DB;

    if ($assessment->grade == 0) {
        ai_assessment_grade_item_update($assessment);
        return;
    }

    $grades = [];
    if ($userid) {
        $userids = [$userid];
    } else {
        $userids = $DB->get_fieldset_select(
            'ai_assessment_attempts',
            'DISTINCT userid',
            'assessmentid = :assessmentid AND status = :status',
            ['assessmentid' => $assessment->id, 'status' => 'graded']
        );
    }

    foreach ($userids as $uid) {
        $grade = ai_assessment_calculate_final_grade($assessment, $uid);
        if ($grade !== null) {
            $grades[$uid] = (object)[
                'userid' => $uid,
                'rawgrade' => $grade,
            ];
        } else if ($nullifnone) {
            $grades[$uid] = (object)[
                'userid' => $uid,
                'rawgrade' => null,
            ];
        }
    }

    ai_assessment_grade_item_update($assessment, $grades);
}

/**
 * Computes a student's final grade according to the activity grading method.
 *
 * @param stdClass $assessment Activity record
 * @param int $userid User ID
 * @return float|null The computed grade or null if no graded attempts
 */
function ai_assessment_calculate_final_grade(stdClass $assessment, int $userid): ?float {
    global $DB;

    $attempts = $DB->get_records('ai_assessment_attempts', [
        'assessmentid' => $assessment->id,
        'userid' => $userid,
        'status' => 'graded',
    ], 'attemptnumber ASC');

    if (empty($attempts)) {
        return null;
    }

    $grades = [];
    foreach ($attempts as $attempt) {
        if ($attempt->final_grade !== null) {
            $grades[] = (float)$attempt->final_grade;
        }
    }

    if (empty($grades)) {
        return null;
    }

    $method = $assessment->gradingmethod ?? 'highest';
    switch ($method) {
        case 'latest':
            return end($grades);
        case 'average':
            return round(array_sum($grades) / count($grades), 2);
        case 'highest':
        default:
            return max($grades);
    }
}

/**
 * Serves files for mod_ai_assessment (reference documents).
 *
 * @param stdClass $course Course object
 * @param stdClass $cm Course module object
 * @param context $context Context object
 * @param string $filearea File area name
 * @param array $args Extra arguments
 * @param bool $forcedownload Whether to force download
 * @param array $options Additional options
 * @return bool
 */
function ai_assessment_pluginfile(
    stdClass $course,
    stdClass $cm,
    context $context,
    string $filearea,
    array $args,
    bool $forcedownload,
    array $options = []
): bool {
    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_login($course, true, $cm);

    if ($filearea !== 'reference_files') {
        return false;
    }

    $itemid = (int)array_shift($args);
    $filename = array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';

    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'mod_ai_assessment', $filearea, $itemid, $filepath, $filename);

    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 0, 0, $forcedownload, $options);
    return true;
}
