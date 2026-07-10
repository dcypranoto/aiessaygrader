<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

global $DB;

$quizid = required_param('quizid', PARAM_INT);
$attemptid = required_param('attemptid', PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);

$quiz = $DB->get_record_sql(
    "SELECT q.id, q.name, q.course, q.sumgrades, q.grade, c.fullname AS coursename
       FROM {quiz} q
       JOIN {course} c ON c.id = q.course
      WHERE q.id = ?",
    [$quizid],
    MUST_EXIST
);

$attempt = $DB->get_record_sql(
    "SELECT qa.id AS attemptid,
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
      WHERE qa.id = ?
        AND qa.quiz = ?",
    [$attemptid, $quizid],
    MUST_EXIST
);

$coursecontext = context_course::instance($quiz->course);
require_capability('mod/quiz:grade', $coursecontext);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/quiz_attempt.php', [
    'quizid' => $quizid,
    'attemptid' => $attemptid,
    'courseid' => $courseid,
]));
$PAGE->set_context($coursecontext);
$PAGE->set_title('AI Essay Grader - Quiz Attempt');
$PAGE->set_heading('AI Essay Grader - Quiz Attempt');

echo $OUTPUT->header();

echo $OUTPUT->heading('AI Essay Grader - Quiz Attempt');

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/local/aiessaygrader/quiz_detail.php', [
        'quizid' => $quizid,
        'courseid' => $quiz->course,
    ]),
    'Back to quiz detail'
));

echo html_writer::tag('h3', 'Course');
echo html_writer::tag('p', format_string($quiz->coursename));

echo html_writer::tag('h3', 'Quiz');
echo html_writer::tag('p', format_string($quiz->name));

echo html_writer::tag('h3', 'Student');
echo html_writer::tag('p', fullname($attempt) . ' (' . s($attempt->email) . ')');

echo html_writer::tag('h3', 'Attempt');
echo html_writer::tag('p', 'Attempt ' . s($attempt->attempt) . ' - ' . s($attempt->state));

echo $OUTPUT->heading('Questions', 3);

$sql = "SELECT qas.id AS questionattemptstepid,
               qas.fraction,
               qa.id AS questionattemptid,
               qa.slot,
               qa.questionid,
               qa.questionsummary,
               qa.rightanswer,
               qa.responsesummary,
               qa.maxmark,
               qa.minfraction,
               qa.maxfraction,
               q.qtype,
               q.name AS questionname
          FROM {question_attempts} qa
          JOIN {question_attempt_steps} qas ON qas.questionattemptid = qa.id
          JOIN {question} q ON q.id = qa.questionid
         WHERE qa.questionusageid = ?
           AND qas.sequencenumber = (
               SELECT MAX(qas2.sequencenumber)
                 FROM {question_attempt_steps} qas2
                WHERE qas2.questionattemptid = qa.id
           )
      ORDER BY qa.slot ASC";

$questions = $DB->get_records_sql($sql, [$attempt->uniqueid]);

if (empty($questions)) {
    echo $OUTPUT->notification('No questions found for this attempt.', 'notifymessage');
} else {
    $essaycount = 0;
    $gradedcount = 0;
    $needsgradingcount = 0;

    foreach ($questions as $question) {
        if ($question->qtype !== 'essay') {
            continue;
        }

        $essaycount++;

        $summarymarkdata = $DB->get_record('question_attempt_step_data', [
            'attemptstepid' => $question->questionattemptstepid,
            'name' => '-mark',
        ]);

        if ($summarymarkdata && $summarymarkdata->value !== '') {
            $gradedcount++;
        } else {
            $needsgradingcount++;
        }
    }

    echo html_writer::tag('div',
        html_writer::tag('strong', 'Essay questions: ') . s($essaycount) . html_writer::empty_tag('br') .
        html_writer::tag('strong', 'Graded: ') . s($gradedcount) . html_writer::empty_tag('br') .
        html_writer::tag('strong', 'Needs grading: ') . s($needsgradingcount),
        [
            'style' => 'border: 1px solid #cce5ff; padding: 12px; background: #eef7ff; margin-bottom: 16px;',
        ]
    );

    $table = new html_table();
    $table->head = ['Slot', 'Question name', 'Type', 'Status', 'Current mark', 'Max mark', 'Action'];

    foreach ($questions as $question) {
        $action = '-';
        $currentmark = '';
        $status = 'Not graded';

        $markdata = $DB->get_record('question_attempt_step_data', [
            'attemptstepid' => $question->questionattemptstepid,
            'name' => '-mark',
        ]);

        if ($markdata && $markdata->value !== '') {
            $currentmark = format_float($markdata->value, 2);
            $status = 'Graded';
        } else if ($question->fraction !== null) {
            $currentmark = format_float($question->fraction * $question->maxmark, 2);
            if ($question->fraction > 0 || $question->qtype !== 'essay') {
                $status = 'Graded';
            }
        }

        if ($question->qtype === 'essay' && $status !== 'Graded') {
            $status = 'Needs grading';
        }

        if ($question->qtype === 'essay') {
            $detailurl = new moodle_url('/local/aiessaygrader/quiz_essay.php', [
                'quizid' => $quizid,
                'attemptid' => $attemptid,
                'questionattemptid' => $question->questionattemptid,
                'courseid' => $quiz->course,
            ]);

            $action = html_writer::link($detailurl, 'Open essay question');
        }

        $table->data[] = [
            s($question->slot),
            format_string($question->questionname),
            s($question->qtype),
            s($status),
            ($currentmark !== '' ? s($currentmark) : '-'),
            format_float($question->maxmark, 2),
            $action,
        ];
    }

    echo html_writer::table($table);
}

echo $OUTPUT->footer();
