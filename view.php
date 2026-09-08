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
 * Main activity view page for mod_aiassessment.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id     = required_param('id', PARAM_INT); // Course Module ID.
$action = optional_param('action', '', PARAM_ALPHA);
$attemptid = optional_param('attemptid', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'aiassessment');
$assessment = $DB->get_record('aiassessment', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/aiassessment:view', $context);

// Page setup.
$PAGE->set_url('/mod/aiassessment/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($assessment->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

$isgrader = has_capability('mod/aiassessment:grade', $context);

// Trigger course module viewed event.
if (!class_exists('\mod_aiassessment\event\course_module_viewed')) {
    require_once(__DIR__ . '/classes/event/course_module_viewed.php');
}
$event = \mod_aiassessment\event\course_module_viewed::create([
    'objectid' => $assessment->id,
    'context'  => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('aiassessment', $assessment);
$event->trigger();

// Handle start/retry action.
if ($action === 'start' && confirm_sesskey()) {
    require_capability('mod/aiassessment:submit', $context);
    try {
        $attempt = \mod_aiassessment\assessment_manager::get_or_create_attempt($assessment, $USER->id, $context->id);
        redirect(new moodle_url('/mod/aiassessment/view.php', ['id' => $cm->id]));
    } catch (\moodle_exception $e) {
        \core\notification::error($e->getMessage());
    }
}

echo $OUTPUT->header();

// Teacher navigation tabs if user is grader.
if ($isgrader) {
    $currenttab = ($action === 'report') ? 'report' : 'view';
    $tabs = [
        new tabobject('view', new moodle_url('/mod/aiassessment/view.php', ['id' => $cm->id]), get_string('modulename', 'mod_aiassessment')),
        new tabobject('report', new moodle_url('/mod/aiassessment/report.php', ['id' => $cm->id]), get_string('teacher_dashboard_title', 'mod_aiassessment')),
    ];
    echo $OUTPUT->tabtree($tabs, $currenttab);
}

// Check student attempts.
$attempts = $DB->get_records('aiassessment_attempts', [
    'assessmentid' => $assessment->id,
    'userid'       => $USER->id,
], 'attemptnumber DESC');

$activeattempt = null;
$latestgradedattempt = null;

foreach ($attempts as $att) {
    if ($att->status === 'in_progress') {
        $activeattempt = $att;
        break;
    } else if ($att->status === 'graded' && !$latestgradedattempt) {
        $latestgradedattempt = $att;
    }
}

// 1. If an attempt is currently in progress, render the chat interface.
if ($activeattempt) {
    $messages = $DB->get_records('aiassessment_messages', ['attemptid' => $activeattempt->id], 'timecreated ASC');
    $messagelist = [];
    foreach ($messages as $m) {
        $messagelist[] = [
            'is_user'        => ($m->role === 'user'),
            'content'        => ($m->role === 'user') ? s($m->content) : format_text($m->content, FORMAT_MARKDOWN),
            'formatted_time' => userdate($m->timecreated, get_string('strftimetime24', 'langconfig')),
        ];
    }

    $fs = get_file_storage();
    $hasdoc = $fs->is_area_empty($context->id, 'mod_aiassessment', 'reference_files', 0) ? false : true;

    $endinghelp = '';
    if ($assessment->ending_mode === 'fixed_turns') {
        $endinghelp = 'Oral exam finishes automatically after ' . $assessment->max_turns . ' responses.';
    } else if ($assessment->ending_mode === 'student_submit') {
        $endinghelp = 'Provide at least ' . $assessment->min_turns . ' responses to enable the submission button.';
    } else {
        $endinghelp = 'The AI examiner will conclude the assessment once your understanding is sufficiently demonstrated.';
    }

    $cansubmit = false;
    if ($assessment->ending_mode === 'student_submit') {
        $cansubmit = ($activeattempt->turns_count >= $assessment->min_turns);
    }

    $templatedata = [
        'assessmentname'    => format_string($assessment->name),
        'attemptnumber'     => $activeattempt->attemptnumber,
        'unlimitedattempts' => ($assessment->maxattempts == 0),
        'maxattempts'       => $assessment->maxattempts,
        'hasdoc'            => $hasdoc,
        'turns_count'       => (int)$activeattempt->turns_count,
        'max_turns'         => (int)$assessment->max_turns,
        'can_submit'        => $cansubmit,
        'messages'          => $messagelist,
        'ending_help_text'  => $endinghelp,
        'maxgrade'          => (float)$assessment->grade,
        'refreshurl'        => (new moodle_url('/mod/aiassessment/view.php', ['id' => $cm->id]))->out(false),
    ];

    echo $OUTPUT->render_from_template('mod_aiassessment/chat_view', $templatedata);

    // Initialize AMD chat module.
    $PAGE->requires->js_call_amd('mod_aiassessment/chat', 'init', [[
        'cmid'       => $cm->id,
        'attemptid'  => $activeattempt->id,
        'minTurns'   => (int)$assessment->min_turns,
        'maxTurns'   => (int)$assessment->max_turns,
        'turnsCount' => (int)$activeattempt->turns_count,
        'endingMode' => $assessment->ending_mode,
    ]]);
} else if ($latestgradedattempt) {
    // 2. Render completed attempt results view.
    $criteria = !empty($latestgradedattempt->rubric_breakdown) ? json_decode($latestgradedattempt->rubric_breakdown, true) : [];
    $strengths = !empty($latestgradedattempt->strengths) ? json_decode($latestgradedattempt->strengths, true) : [];
    $improvements = !empty($latestgradedattempt->improvements) ? json_decode($latestgradedattempt->improvements, true) : [];

    $messages = $DB->get_records('aiassessment_messages', ['attemptid' => $latestgradedattempt->id], 'timecreated ASC');
    $messagelist = [];
    foreach ($messages as $m) {
        $messagelist[] = [
            'is_user' => ($m->role === 'user'),
            'content' => ($m->role === 'user') ? s($m->content) : format_text($m->content, FORMAT_MARKDOWN),
        ];
    }

    $attemptscount = count($attempts);
    $canretake = ($assessment->maxattempts == 0 || $attemptscount < $assessment->maxattempts);

    $ispassed = false;
    if ($assessment->gradepass > 0) {
        $ispassed = ($latestgradedattempt->final_grade >= $assessment->gradepass);
    } else {
        $ispassed = ($latestgradedattempt->raw_grade >= 50);
    }

    $retakeurl = new moodle_url('/mod/aiassessment/view.php', [
        'id'      => $cm->id,
        'action'  => 'start',
        'sesskey' => sesskey(),
    ]);

    $exporturl = new moodle_url('/mod/aiassessment/export.php', [
        'id'        => $cm->id,
        'attemptid' => $latestgradedattempt->id,
    ]);

    $templatedata = [
        'assessmentname'   => format_string($assessment->name),
        'attemptnumber'    => $latestgradedattempt->attemptnumber,
        'completed_date'   => userdate($latestgradedattempt->timecompleted),
        'raw_grade'        => round((float)$latestgradedattempt->raw_grade, 1),
        'final_grade'      => round((float)$latestgradedattempt->final_grade, 2),
        'maxgrade'         => (float)$assessment->grade,
        'is_passed'        => $ispassed,
        'teacher_override' => !empty($latestgradedattempt->teacher_override),
        'teacher_feedback' => $latestgradedattempt->teacher_feedback,
        'feedback_summary' => format_text($latestgradedattempt->feedback_summary, FORMAT_MARKDOWN),
        'criteria'         => is_array($criteria) ? $criteria : [],
        'strengths'        => is_array($strengths) ? $strengths : [],
        'improvements'     => is_array($improvements) ? $improvements : [],
        'messages'         => $messagelist,
        'message_count'    => count($messagelist),
        'can_retake'       => $canretake,
        'retakeurl'        => $retakeurl->out(false),
        'exporturl'        => $exporturl->out(false),
    ];

    echo $OUTPUT->render_from_template('mod_aiassessment/results_view', $templatedata);
} else {
    // 3. No attempts yet: Render activity overview & Start button.
    echo $OUTPUT->box_start('generalbox py-4 px-3 bg-white rounded-4 shadow-sm border-0');
    echo $OUTPUT->heading(format_string($assessment->name), 3, 'fw-bold mb-3');

    if (!empty($assessment->intro)) {
        echo format_module_intro('aiassessment', $assessment, $cm->id);
    }

    echo '<div class="row mt-4 mb-4">';
    echo '<div class="col-md-6 mb-3">';
    echo '<div class="p-3 bg-light rounded-3">';
    echo '<h6 class="fw-bold mb-2"><i class="fa fa-info-circle text-primary me-2"></i>' . get_string('instructions_title', 'mod_aiassessment') . '</h6>';
    echo '<ul class="list-unstyled mb-0 small text-muted">';
    echo '<li class="mb-1">• <strong>Assessment Format:</strong> Interactive AI Oral Dialogue</li>';
    echo '<li class="mb-1">• <strong>Maximum Turns:</strong> ' . $assessment->max_turns . ' exchanges</li>';
    if ($assessment->ending_mode === 'student_submit') {
        echo '<li class="mb-1">• <strong>Minimum Required:</strong> ' . $assessment->min_turns . ' responses before submitting</li>';
    }
    echo '<li class="mb-1">• <strong>Attempts Allowed:</strong> ' . ($assessment->maxattempts == 0 ? 'Unlimited' : $assessment->maxattempts) . '</li>';
    echo '<li class="mb-1">• <strong>Max Grade:</strong> ' . $assessment->grade . ' points</li>';
    echo '</ul>';
    echo '</div>';
    echo '</div>';

    echo '<div class="col-md-6 mb-3">';
    echo '<div class="p-3 bg-light rounded-3">';
    echo '<h6 class="fw-bold mb-2"><i class="fa fa-sliders text-primary me-2"></i>' . get_string('rubric', 'mod_aiassessment') . '</h6>';
    echo '<div class="small text-muted" style="white-space: pre-line;">' . s($assessment->rubric) . '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';

    $starturl = new moodle_url('/mod/aiassessment/view.php', [
        'id'      => $cm->id,
        'action'  => 'start',
        'sesskey' => sesskey(),
    ]);

    echo '<div class="text-center mt-3">';
    echo '<a href="' . $starturl->out() . '" class="btn btn-primary btn-lg rounded-pill px-5 shadow-sm">';
    echo '<i class="fa fa-comments me-2"></i>' . get_string('start_assessment', 'mod_aiassessment');
    echo '</a>';
    echo '</div>';

    echo $OUTPUT->box_end();
}

echo $OUTPUT->footer();
