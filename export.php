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
 * Printable/PDF assessment report export for mod_aiassessment.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$id        = required_param('id', PARAM_INT);
$attemptid = required_param('attemptid', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'aiassessment');
$assessment = $DB->get_record('aiassessment', ['id' => $cm->instance], '*', MUST_EXIST);
$attempt    = $DB->get_record('aiassessment_attempts', ['id' => $attemptid, 'assessmentid' => $assessment->id], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/aiassessment:view', $context);

$isgrader = has_capability('mod/aiassessment:grade', $context);
if ((int)$attempt->userid !== (int)$USER->id && !$isgrader) {
    throw new \moodle_exception('error_no_active_attempt', 'mod_aiassessment');
}

$student = $DB->get_record('user', ['id' => $attempt->userid], '*', MUST_EXIST);
$messages = $DB->get_records('aiassessment_messages', ['attemptid' => $attempt->id], 'timecreated ASC');
$criteria = !empty($attempt->rubric_breakdown) ? json_decode($attempt->rubric_breakdown, true) : [];
$strengths = !empty($attempt->strengths) ? json_decode($attempt->strengths, true) : [];
$improvements = !empty($attempt->improvements) ? json_decode($attempt->improvements, true) : [];

$timeformat = get_string('strftimetime24', 'langconfig');
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="<?php echo s(current_language()); ?>" dir="<?php echo right_to_left() ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo s($assessment->name . ' - ' . fullname($student)); ?></title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; line-height: 1.6; color: #1e293b; padding: 30px; max-width: 850px; margin: 0 auto; }
        .header { border-bottom: 2px solid #0d6efd; padding-bottom: 15px; margin-bottom: 25px; }
        .title { font-size: 24px; font-weight: bold; margin: 0 0 5px 0; color: #0f172a; }
        .meta { color: #64748b; font-size: 14px; }
        .score-box { background: #f1f5f9; border-radius: 10px; padding: 20px; text-align: center; margin-bottom: 25px; }
        .score-num { font-size: 38px; font-weight: bold; color: #0d6efd; margin-bottom: 5px; }
        .section-title { font-size: 18px; font-weight: bold; margin: 25px 0 10px 0; color: #334155; border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; }
        .criterion { background: #f8fafc; border-left: 4px solid #0d6efd; padding: 12px 16px; margin-bottom: 10px; border-radius: 4px; }
        .criterion-head { display: flex; justify-content: space-between; font-weight: bold; font-size: 14px; margin-bottom: 4px; }
        .transcript-bubble { padding: 10px 14px; border-radius: 8px; margin-bottom: 12px; font-size: 14px; }
        .bubble-user { background: #e0f2fe; border: 1px solid #bae6fd; }
        .bubble-ai { background: #f8fafc; border: 1px solid #e2e8f0; }
        .bubble-sender { font-weight: bold; font-size: 12px; color: #64748b; margin-bottom: 3px; }
        .print-btn { background: #0d6efd; color: white; border: none; padding: 10px 20px; border-radius: 20px; cursor: pointer; font-size: 14px; font-weight: bold; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print" style="text-align: right; margin-bottom: 20px;">
        <button id="ai-print-btn" class="print-btn"><?php echo get_string('print_save_pdf', 'mod_aiassessment'); ?></button>
    </div>

    <div class="header">
        <h1 class="title"><?php echo s($assessment->name) . ' - ' . get_string('report_title_suffix', 'mod_aiassessment'); ?></h1>
        <div class="meta">
            <strong><?php echo get_string('student_name', 'mod_aiassessment'); ?>:</strong> <?php echo fullname($student); ?> (<?php echo s($student->email); ?>) &bull;
            <strong><?php echo get_string('course'); ?>:</strong> <?php echo s($course->fullname); ?> &bull;
            <strong><?php echo get_string('attempt_num', 'mod_aiassessment'); ?>:</strong> #<?php echo $attempt->attemptnumber; ?> &bull;
            <strong><?php echo get_string('date_submitted', 'mod_aiassessment'); ?>:</strong> <?php echo userdate($attempt->timecompleted ?: time()); ?>
        </div>
    </div>

    <div class="score-box">
        <div class="score-num"><?php echo ($attempt->final_grade !== null ? $attempt->final_grade : 0); ?> / <?php echo $assessment->grade; ?></div>
        <div><?php echo get_string('score_percentage_label', 'mod_aiassessment'); ?>: <strong><?php echo round((float)$attempt->raw_grade, 1); ?>%</strong></div>
        <?php if (!empty($attempt->teacher_override)) : ?>
            <div style="color: #0284c7; font-size: 13px; margin-top: 5px;"><?php echo get_string('grade_moderated_note', 'mod_aiassessment'); ?></div>
        <?php endif; ?>
    </div>

    <div class="section-title"><?php echo get_string('overall_feedback_title', 'mod_aiassessment'); ?></div>
    <p><?php echo nl2br(s($attempt->feedback_summary ?? '')); ?></p>

    <?php if (!empty($criteria)) : ?>
        <div class="section-title"><?php echo get_string('rubric_breakdown_title', 'mod_aiassessment'); ?></div>
        <?php foreach ($criteria as $c) : ?>
            <div class="criterion">
                <div class="criterion-head">
                    <span><?php echo s($c['name'] ?? ''); ?></span>
                    <span><?php echo s($c['score'] ?? 0); ?>%</span>
                </div>
                <div style="font-size: 13px; color: #475569;"><?php echo s($c['feedback'] ?? ''); ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($strengths)) : ?>
        <div class="section-title"><?php echo get_string('strengths_title', 'mod_aiassessment'); ?></div>
        <ul>
            <?php foreach ($strengths as $st) : ?>
                <li style="color: #166534; margin-bottom: 4px;"><?php echo s($st); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if (!empty($improvements)) : ?>
        <div class="section-title"><?php echo get_string('improvements_title', 'mod_aiassessment'); ?></div>
        <ul>
            <?php foreach ($improvements as $imp) : ?>
                <li style="color: #9a3412; margin-bottom: 4px;"><?php echo s($imp); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <div class="section-title"><?php echo get_string('full_transcript_title', 'mod_aiassessment'); ?></div>
    <?php foreach ($messages as $m) : ?>
        <?php
        $isuser = ($m->role === 'user');
        $sender = $isuser ? fullname($student) : get_string('role_examiner', 'mod_aiassessment');
        $bclass = $isuser ? 'bubble-user' : 'bubble-ai';
        ?>
        <div class="transcript-bubble <?php echo $bclass; ?>">
            <div class="bubble-sender"><?php echo s($sender); ?> (<?php echo userdate($m->timecreated, $timeformat); ?>)</div>
            <div><?php echo nl2br(s($m->content)); ?></div>
        </div>
    <?php endforeach; ?>
    <script>
        document.getElementById('ai-print-btn')?.addEventListener('click', function() {
            window.print();
        });
    </script>
</body>
</html>
