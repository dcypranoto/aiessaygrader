<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$courseid = optional_param('courseid', 0, PARAM_INT);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/assignment.php', [
    'courseid' => $courseid,
]));
$PAGE->set_context($context);
$PAGE->set_title('AI Essay Grader - Assignment');
$PAGE->set_heading('AI Essay Grader - Assignment');

echo $OUTPUT->header();

echo $OUTPUT->heading('AI Essay Grader - Assignment');

echo html_writer::tag('p', 'This page lists Moodle assignments for AI-assisted grading.');

global $DB;

$coursesql = "SELECT DISTINCT c.id, c.fullname
                FROM {course} c
                JOIN {assign} a ON a.course = c.id
            ORDER BY c.fullname ASC";

$courses = $DB->get_records_sql($coursesql);

$options = [0 => 'All courses'];
foreach ($courses as $course) {
    $options[$course->id] = format_string($course->fullname);
}

echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => new moodle_url('/local/aiessaygrader/assignment.php'),
]);

echo html_writer::label('Select course', 'courseid');
echo html_writer::empty_tag('br');

echo html_writer::select($options, 'courseid', $courseid, false, [
    'id' => 'courseid',
    'class' => 'custom-select',
    'onchange' => 'this.form.submit();',
]);

echo html_writer::end_tag('form');

echo html_writer::empty_tag('br');

$params = [];
$where = '';

if ($courseid > 0) {
    $where = 'WHERE a.course = ?';
    $params[] = $courseid;
}

$sql = "SELECT a.id, a.name, a.timemodified, c.fullname AS coursename
          FROM {assign} a
          JOIN {course} c ON c.id = a.course
          $where
      ORDER BY a.timemodified DESC, c.fullname ASC, a.name ASC";

$assignments = $DB->get_records_sql($sql, $params);

if (empty($assignments)) {
    echo $OUTPUT->notification('No assignments found.', 'notifymessage');
} else {
    $table = new html_table();
    $table->head = ['Course', 'Assignment name', 'Assignment ID', 'Last modified', 'Action'];

    foreach ($assignments as $assignment) {
        $detailurl = new moodle_url('/local/aiessaygrader/assignment_detail.php', [
            'assignid' => $assignment->id,
        ]);

        $table->data[] = [
            format_string($assignment->coursename),
            format_string($assignment->name),
            $assignment->id,
            userdate($assignment->timemodified),
            html_writer::link($detailurl, 'Open'),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
