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
 * Lists all instances of mod_ai_assessment in a specific course.
 *
 * @package     mod_ai_assessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

$id = required_param('id', PARAM_INT); // Course ID.

$course = $DB->get_record('course', ['id' => $id], '*', MUST_EXIST);
require_course_login($course);

$context = context_course::instance($course->id);
require_capability('mod/ai_assessment:view', $context);

$PAGE->set_url('/mod/ai_assessment/index.php', ['id' => $course->id]);
$PAGE->set_title(format_string($course->fullname) . ': ' . get_string('modulenameplural', 'mod_ai_assessment'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_context($context);

// Trigger instances list viewed event.
$event = \core\event\course_module_instance_list_viewed::create([
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->trigger();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('modulenameplural', 'mod_ai_assessment'));

$assessments = get_all_instances_in_course('ai_assessment', $course);

if (empty($assessments)) {
    notice(get_string('thereareno', 'moodle', get_string('modulenameplural', 'mod_ai_assessment')), new moodle_url('/course/view.php', ['id' => $course->id]));
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->attributes['class'] = 'generaltable mod_index';
$table->head = [
    get_string('name'),
    get_string('ending_mode', 'mod_ai_assessment'),
    get_string('grade'),
];
$table->align = ['left', 'center', 'center'];

foreach ($assessments as $a) {
    $link = html_writer::link(
        new moodle_url('/mod/ai_assessment/view.php', ['id' => $a->coursemodule]),
        format_string($a->name)
    );

    $endingmodelabel = get_string('ending_' . $a->ending_mode, 'mod_ai_assessment');

    $table->data[] = [
        $link,
        $endingmodelabel,
        $a->grade,
    ];
}

echo html_writer::table($table);
echo $OUTPUT->footer();
