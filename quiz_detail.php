<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

global $DB;

$quizid = required_param('quizid', PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);

$quiz = $DB->get_record_sql(
    "SELECT q.id, q.name, q.course, q.sumgrades, q.grade, c.fullname AS coursename
       FROM {quiz} q
       JOIN {course} c ON c.id = q.course
      WHERE q.id = ?",
    [$quizid],
    MUST_EXIST
);

$coursecontext = context_course::instance($quiz->course);
require_capability('mod/quiz:grade', $coursecontext);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/quiz_detail.php', [
    'quizid' => $quizid,
    'courseid' => $courseid,
]));
$PAGE->set_context($coursecontext);
$PAGE->set_title('AI Essay Grader - Quiz Detail');
$PAGE->set_heading('AI Essay Grader - Quiz Detail');

echo $OUTPUT->header();

echo $OUTPUT->heading('AI Essay Grader - Quiz Detail');

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/local/aiessaygrader/quiz.php', ['courseid' => $quiz->course]),
    'Back to quiz list'
));

echo html_writer::tag('h3', 'Course');
echo html_writer::tag('p', format_string($quiz->coursename));

echo html_writer::tag('h3', 'Quiz');
echo html_writer::tag('p', format_string($quiz->name));

echo html_writer::tag('h3', 'Quiz grade');
echo html_writer::tag('p', s($quiz->grade));

echo $OUTPUT->heading('Attempts', 3);

$sql = "SELECT qa.id AS attemptid,
               qa.uniqueid,
               qa.userid,
               qa.attempt,
               qa.state,
               qa.sumgrades,
               qa.timestart,
               qa.timefinish,
               u.firstname,
               u.lastname,
               u.email
          FROM {quiz_attempts} qa
          JOIN {user} u ON u.id = qa.userid
         WHERE qa.quiz = ?
      ORDER BY qa.timefinish DESC, qa.timestart DESC";

$attempts = $DB->get_records_sql($sql, [$quizid]);

if (empty($attempts)) {
    echo $OUTPUT->notification('No attempts found for this quiz.', 'notifymessage');
} else {
    $table = new html_table();
    $table->head = ['Student', 'Email', 'Attempt', 'State', 'Sum grades', 'Essay questions', 'Graded', 'Needs grading', 'Finished', 'Action'];

    foreach ($attempts as $attempt) {
        $detailurl = new moodle_url('/local/aiessaygrader/quiz_attempt.php', [
            'quizid' => $quizid,
            'attemptid' => $attempt->attemptid,
            'courseid' => $quiz->course,
        ]);

        $finished = $attempt->timefinish ? userdate($attempt->timefinish) : '-';

        $summarysql = "SELECT qa.id AS questionattemptid,
                              qas.id AS lateststepid
                         FROM {question_attempts} qa
                         JOIN {question} q ON q.id = qa.questionid
                         JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id
                        WHERE qa.questionusageid = ?
                          AND q.qtype = ?
                          AND qas.sequencenumber = (
                              SELECT MAX(qas2.sequencenumber)
                                FROM {question_attempt_steps} qas2
                               WHERE qas2.questionattemptid = qa.id
                          )";

        $essayquestions = $DB->get_records_sql($summarysql, [$attempt->uniqueid, 'essay']);

        $essaycount = count($essayquestions);
        $gradedcount = 0;

        foreach ($essayquestions as $essayquestion) {
            $markdata = $DB->get_record('question_attempt_step_data', [
                'attemptstepid' => $essayquestion->lateststepid,
                'name' => '-mark',
            ]);

            if ($markdata && $markdata->value !== '') {
                $gradedcount++;
            }
        }

        $needsgradingcount = $essaycount - $gradedcount;

        if ($needsgradingcount > 0) {
            $needsgradingdisplay = html_writer::span(
                s($needsgradingcount),
                'badge badge-danger',
                ['style' => 'font-size: 0.95rem;']
            );
        } else {
            $needsgradingdisplay = html_writer::span(
                '0',
                'badge badge-success',
                ['style' => 'font-size: 0.95rem;']
            );
        }

        $table->data[] = [
            fullname($attempt),
            s($attempt->email),
            s($attempt->attempt),
            s($attempt->state),
            format_float($attempt->sumgrades, 2),
            s($essaycount),
            s($gradedcount),
            $needsgradingdisplay,
            $finished,
            html_writer::link($detailurl, 'Open attempt'),
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
