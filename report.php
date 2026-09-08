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
 * Teacher grading report and attempt review dashboard for mod_ai_assessment.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id        = required_param('id', PARAM_INT); // Course Module ID.
$attemptid = optional_param('attemptid', 0, PARAM_INT);
$action    = optional_param('action', '', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'ai_assessment');
$assessment = $DB->get_record('ai_assessment', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/ai_assessment:grade', $context);

$PAGE->set_url('/mod/ai_assessment/report.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($assessment->name) . ': ' . get_string('teacher_dashboard_title', 'mod_ai_assessment'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Process manual grade override submission.
if ($action === 'saveoverride' && data_submitted() && confirm_sesskey()) {
    $overridegrade    = required_param('override_grade', PARAM_FLOAT);
    $overridefeedback = optional_param('override_feedback', '', PARAM_RAW);
    $targetattemptid  = required_param('target_attemptid', PARAM_INT);

    $attempt = $DB->get_record('ai_assessment_attempts', ['id' => $targetattemptid, 'assessmentid' => $assessment->id], '*', MUST_EXIST);

    $attempt->final_grade      = round($overridegrade, 2);
    $attempt->teacher_override = 1;
    $attempt->teacher_feedback = trim($overridefeedback);
    $attempt->teacher_id       = $USER->id;
    $attempt->timemodified     = time();

    $DB->update_record('ai_assessment_attempts', $attempt);
    ai_assessment_update_grades($assessment, $attempt->userid);

    \core\notification::success(get_string('override_success', 'mod_ai_assessment'));
    redirect(new moodle_url('/mod/ai_assessment/report.php', ['id' => $cm->id, 'attemptid' => $attempt->id, 'action' => 'review']));
}

echo $OUTPUT->header();

// Tab navigation.
$tabs = [
    new tabobject('view', new moodle_url('/mod/ai_assessment/view.php', ['id' => $cm->id]), get_string('modulename', 'mod_ai_assessment')),
    new tabobject('report', new moodle_url('/mod/ai_assessment/report.php', ['id' => $cm->id]), get_string('teacher_dashboard_title', 'mod_ai_assessment')),
];
echo $OUTPUT->tabtree($tabs, 'report');

// Detailed Single Attempt Review View.
if ($attemptid && $action === 'review') {
    $attempt = $DB->get_record('ai_assessment_attempts', ['id' => $attemptid, 'assessmentid' => $assessment->id], '*', MUST_EXIST);
    $student = $DB->get_record('user', ['id' => $attempt->userid], '*', MUST_EXIST);

    $messages = $DB->get_records('ai_assessment_messages', ['attemptid' => $attempt->id], 'timecreated ASC');
    $criteria = !empty($attempt->rubric_breakdown) ? json_decode($attempt->rubric_breakdown, true) : [];
    $strengths = !empty($attempt->strengths) ? json_decode($attempt->strengths, true) : [];
    $improvements = !empty($attempt->improvements) ? json_decode($attempt->improvements, true) : [];

    echo '<div class="mb-3">';
    echo '<a href="' . (new moodle_url('/mod/ai_assessment/report.php', ['id' => $cm->id]))->out() . '" class="btn btn-outline-secondary btn-sm rounded-pill">';
    echo '<i class="fa fa-arrow-left me-1"></i>Back to Attempts List</a>';
    echo '</div>';

    echo '<div class="card border-0 shadow-sm rounded-4 mb-4">';
    echo '<div class="card-header bg-white p-4 border-bottom d-flex justify-content-between align-items-center">';
    echo '<div class="d-flex align-items-center">';
    echo $OUTPUT->user_picture($student, ['size' => 48, 'class' => 'rounded-circle me-3']);
    echo '<div>';
    echo '<h5 class="mb-0 fw-bold">' . fullname($student) . '</h5>';
    echo '<small class="text-muted">' . s($student->email) . ' • Attempt #' . $attempt->attemptnumber . ' (' . ucfirst($attempt->status) . ')</small>';
    echo '</div></div>';

    echo '<div>';
    echo '<span class="badge bg-primary fs-6 px-3 py-2 rounded-pill">';
    echo ($attempt->final_grade !== null ? $attempt->final_grade : '--') . ' / ' . $assessment->grade;
    echo '</span>';
    echo '</div></div>';

    echo '<div class="card-body p-4">';
    echo '<div class="row mb-4">';
    echo '<div class="col-lg-7 mb-4">';
    echo '<h5 class="fw-bold mb-3"><i class="fa fa-comments text-primary me-2"></i>Verbatim Conversation Transcript</h5>';
    echo '<div class="p-3 bg-light rounded-4 overflow-auto" style="max-height: 480px;">';
    foreach ($messages as $m) {
        $isuser = ($m->role === 'user');
        $sender = $isuser ? fullname($student) : 'AI Examiner';
        $bubble = $isuser ? 'bg-primary text-white ms-auto' : 'bg-white text-dark border';
        echo '<div class="mb-3 d-flex flex-column ' . ($isuser ? 'align-items-end' : 'align-items-start') . '">';
        echo '<small class="text-muted mb-1"><strong>' . s($sender) . '</strong> (' . userdate($m->timecreated, get_string('strftimetime24', 'langconfig')) . ')</small>';
        echo '<div class="p-3 rounded-4 ' . $bubble . '" style="max-width: 85%;">' . format_text($m->content, FORMAT_MARKDOWN) . '</div>';
        echo '</div>';
    }
    echo '</div></div>';

    echo '<div class="col-lg-5">';
    echo '<h5 class="fw-bold mb-3"><i class="fa fa-sliders text-primary me-2"></i>AI Rubric Evaluation</h5>';
    if (!empty($criteria)) {
        foreach ($criteria as $c) {
            echo '<div class="card border-0 bg-light rounded-3 p-3 mb-2">';
            echo '<div class="d-flex justify-content-between align-items-center mb-1">';
            echo '<strong class="small text-dark">' . s($c['name'] ?? '') . '</strong>';
            echo '<span class="badge bg-secondary rounded-pill">' . ($c['score'] ?? 0) . '%</span>';
            echo '</div>';
            echo '<small class="text-muted">' . s($c['feedback'] ?? '') . '</small>';
            echo '</div>';
        }
    }

    echo '<div class="mt-4 p-3 bg-light rounded-4 border">';
    echo '<h6 class="fw-bold mb-3"><i class="fa fa-pencil text-primary me-2"></i>' . get_string('override_grade_title', 'mod_ai_assessment') . '</h6>';
    echo '<form method="post" action="' . (new moodle_url('/mod/ai_assessment/report.php', ['id' => $cm->id]))->out() . '">';
    echo '<input type="hidden" name="action" value="saveoverride">';
    echo '<input type="hidden" name="sesskey" value="' . sesskey() . '">';
    echo '<input type="hidden" name="target_attemptid" value="' . $attempt->id . '">';

    echo '<div class="mb-3">';
    echo '<label class="form-label small fw-bold">' . get_string('new_grade', 'mod_ai_assessment') . ' (0 - ' . $assessment->grade . '):</label>';
    echo '<input type="number" step="0.1" min="0" max="' . $assessment->grade . '" name="override_grade" class="form-control" value="' . ($attempt->final_grade !== null ? $attempt->final_grade : 0) . '" required>';
    echo '</div>';

    echo '<div class="mb-3">';
    echo '<label class="form-label small fw-bold">' . get_string('new_feedback', 'mod_ai_assessment') . ':</label>';
    echo '<textarea name="override_feedback" class="form-control" rows="3">' . s($attempt->teacher_feedback ?? '') . '</textarea>';
    echo '</div>';

    echo '<button type="submit" class="btn btn-primary btn-sm rounded-pill px-4">';
    echo '<i class="fa fa-save me-1"></i>' . get_string('save_grade_override', 'mod_ai_assessment');
    echo '</button>';
    echo '</form>';
    echo '</div></div></div>';

    echo '</div></div>';
} else {
    // Overview Table of All Attempts.
    $attempts = $DB->get_records('ai_assessment_attempts', ['assessmentid' => $assessment->id], 'timemodified DESC');

    $totalattempts = count($attempts);
    $gradedattempts = 0;
    $gradesum = 0;

    foreach ($attempts as $a) {
        if ($a->status === 'graded') {
            $gradedattempts++;
            $gradesum += (float)$a->final_grade;
        }
    }
    $avggrade = $gradedattempts > 0 ? round($gradesum / $gradedattempts, 1) : 0;

    echo '<div class="row mb-4">';
    echo '<div class="col-md-4 mb-2"><div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center">';
    echo '<div class="text-muted small">' . get_string('total_attempts', 'mod_ai_assessment') . '</div>';
    echo '<h3 class="fw-bold mb-0 text-dark">' . $totalattempts . '</h3>';
    echo '</div></div>';

    echo '<div class="col-md-4 mb-2"><div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center">';
    echo '<div class="text-muted small">' . get_string('graded_attempts', 'mod_ai_assessment') . '</div>';
    echo '<h3 class="fw-bold mb-0 text-success">' . $gradedattempts . '</h3>';
    echo '</div></div>';

    echo '<div class="col-md-4 mb-2"><div class="card border-0 shadow-sm rounded-4 p-3 bg-white text-center">';
    echo '<div class="text-muted small">' . get_string('average_grade', 'mod_ai_assessment') . '</div>';
    echo '<h3 class="fw-bold mb-0 text-primary">' . $avggrade . ' <span class="fs-6 text-muted">/ ' . $assessment->grade . '</span></h3>';
    echo '</div></div>';
    echo '</div>';

    echo '<div class="card border-0 shadow-sm rounded-4 overflow-hidden">';
    echo '<div class="card-header bg-white p-3 border-bottom"><h5 class="mb-0 fw-bold">' . get_string('teacher_dashboard_title', 'mod_ai_assessment') . '</h5></div>';
    echo '<div class="table-responsive">';
    echo '<table class="table table-hover align-middle mb-0">';
    echo '<thead class="bg-light"><tr>';
    echo '<th>' . get_string('student_name', 'mod_ai_assessment') . '</th>';
    echo '<th class="text-center">' . get_string('attempt_num', 'mod_ai_assessment') . '</th>';
    echo '<th class="text-center">' . get_string('status', 'mod_ai_assessment') . '</th>';
    echo '<th class="text-center">' . get_string('grade_display', 'mod_ai_assessment') . '</th>';
    echo '<th>' . get_string('date_submitted', 'mod_ai_assessment') . '</th>';
    echo '<th class="text-end">' . get_string('actions', 'mod_ai_assessment') . '</th>';
    echo '</tr></thead><tbody>';

    if (empty($attempts)) {
        echo '<tr><td colspan="6" class="text-center py-4 text-muted">No student attempts recorded yet.</td></tr>';
    } else {
        foreach ($attempts as $a) {
            $user = $DB->get_record('user', ['id' => $a->userid]);
            $statusbadge = ($a->status === 'graded') ? 'bg-success' : 'bg-warning text-dark';
            $gradedisplay = ($a->final_grade !== null) ? ('<strong>' . $a->final_grade . '</strong> / ' . $assessment->grade) : '--';
            if (!empty($a->teacher_override)) {
                $gradedisplay .= ' <i class="fa fa-pencil text-primary" title="Grade overridden by instructor"></i>';
            }

            $reviewurl = new moodle_url('/mod/ai_assessment/report.php', [
                'id'        => $cm->id,
                'attemptid' => $a->id,
                'action'    => 'review',
            ]);

            echo '<tr>';
            echo '<td>' . ($user ? fullname($user) : 'Unknown user') . '</td>';
            echo '<td class="text-center">#' . $a->attemptnumber . '</td>';
            echo '<td class="text-center"><span class="badge rounded-pill ' . $statusbadge . '">' . ucfirst($a->status) . '</span></td>';
            echo '<td class="text-center">' . $gradedisplay . '</td>';
            echo '<td>' . ($a->timecompleted ? userdate($a->timecompleted) : 'In progress') . '</td>';
            echo '<td class="text-end"><a href="' . $reviewurl->out() . '" class="btn btn-sm btn-outline-primary rounded-pill px-3">' . get_string('view_transcript', 'mod_ai_assessment') . '</a></td>';
            echo '</tr>';
        }
    }

    echo '</tbody></table></div></div>';
}

echo $OUTPUT->footer();
