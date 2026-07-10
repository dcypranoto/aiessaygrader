<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$courseid = optional_param('courseid', 0, PARAM_INT);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/quiz.php', [
    'courseid' => $courseid,
]));
$PAGE->set_context($context);
$PAGE->set_title('AI Essay Grader - Quiz Essay');
$PAGE->set_heading('AI Essay Grader - Quiz Essay');

echo $OUTPUT->header();

echo $OUTPUT->heading('AI Essay Grader - Quiz Essay');

echo html_writer::tag('p', 'This page lists Moodle quizzes for AI-assisted essay question grading.');

global $DB;

$coursesql = "SELECT DISTINCT c.id, c.fullname
                FROM {course} c
                JOIN {quiz} q ON q.course = c.id
            ORDER BY c.fullname ASC";

$courses = $DB->get_records_sql($coursesql);

$options = [0 => 'All courses'];
foreach ($courses as $course) {
    $options[$course->id] = format_string($course->fullname);
}

echo html_writer::start_tag('form', [
    'method' => 'get',
    'action' => new moodle_url('/local/aiessaygrader/quiz.php'),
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
    $where = 'WHERE q.course = ?';
    $params[] = $courseid;
}

$sql = "SELECT q.id, q.name, q.timemodified, c.fullname AS coursename
          FROM {quiz} q
          JOIN {course} c ON c.id = q.course
          $where
      ORDER BY q.timemodified DESC, c.fullname ASC, q.name ASC";

$quizzes = $DB->get_records_sql($sql, $params);

if (empty($quizzes)) {
    echo $OUTPUT->notification('No quizzes found.', 'notifymessage');
} else {
    $table = new html_table();
    $table->head = ['Course', 'Quiz name', 'Quiz ID', 'Last modified', 'Action'];

    foreach ($quizzes as $quiz) {
        $detailurl = new moodle_url('/local/aiessaygrader/quiz_detail.php', [
            'quizid' => $quiz->id,
            'courseid' => $courseid,
        ]);

        $table->data[] = [
            format_string($quiz->coursename),
            format_string($quiz->name),
            $quiz->id,
            userdate($quiz->timemodified),
            html_writer::link($detailurl, 'Open'),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
