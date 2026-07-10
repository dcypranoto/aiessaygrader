<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

global $DB;

$assignid = required_param('assignid', PARAM_INT);

$assignment = $DB->get_record_sql(
    "SELECT a.id, a.name, a.intro, a.grade, a.course, c.fullname AS coursename
       FROM {assign} a
       JOIN {course} c ON c.id = a.course
      WHERE a.id = ?",
    [$assignid],
    MUST_EXIST
);

$coursecontext = context_course::instance($assignment->course);
require_capability('mod/assign:grade', $coursecontext);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/assignment_detail.php', [
    'assignid' => $assignid,
]));
$PAGE->set_context($coursecontext);
$PAGE->set_title('AI Essay Grader - Assignment Detail');
$PAGE->set_heading('AI Essay Grader - Assignment Detail');

echo $OUTPUT->header();

echo $OUTPUT->heading('AI Essay Grader - Assignment Detail');

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/local/aiessaygrader/assignment.php', ['courseid' => $assignment->course]),
    'Back to assignment list'
));

echo html_writer::tag('h3', 'Course');
echo html_writer::tag('p', format_string($assignment->coursename));

echo html_writer::tag('h3', 'Assignment');
echo html_writer::tag('p', format_string($assignment->name));

echo html_writer::tag('h3', 'Maximum grade');
echo html_writer::tag('p', s($assignment->grade));

echo html_writer::tag('h3', 'Assignment instruction');
echo html_writer::tag('div', format_text($assignment->intro, FORMAT_HTML), [
    'style' => 'border: 1px solid #ddd; padding: 12px; background: #f8f9fa;',
]);

echo $OUTPUT->heading('Submissions', 3);

$sql = "SELECT s.id AS submissionid,
               s.userid,
               s.status,
               s.timemodified,
               u.firstname,
               u.lastname,
               u.email
          FROM {assign_submission} s
          JOIN {user} u ON u.id = s.userid
         WHERE s.assignment = ?
           AND s.latest = 1
      ORDER BY u.lastname ASC, u.firstname ASC";

$submissions = $DB->get_records_sql($sql, [$assignid]);

if (empty($submissions)) {
    echo $OUTPUT->notification('No submissions found for this assignment.', 'notifymessage');
} else {
    $table = new html_table();
    $table->head = ['Student', 'Email', 'Status', 'Last modified', 'Action'];

    foreach ($submissions as $submission) {
        $detailurl = new moodle_url('/local/aiessaygrader/submission_detail.php', [
            'assignid' => $assignid,
            'submissionid' => $submission->submissionid,
            'courseid' => $assignment->course,
        ]);

        $table->data[] = [
            fullname($submission),
            s($submission->email),
            s($submission->status),
            userdate($submission->timemodified),
            html_writer::link($detailurl, 'Open submission'),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
