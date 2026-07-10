<?php
// This file is part of Moodle - http://moodle.org/

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

require_login();
require_sesskey();

global $DB;

$quizid = required_param('quizid', PARAM_INT);
$attemptid = required_param('attemptid', PARAM_INT);
$slot = required_param('slot', PARAM_INT);
$mark = required_param('mark', PARAM_RAW);
$feedbacktext = optional_param('feedbacktext', '', PARAM_RAW);

@ini_set('display_errors', '0');
@error_reporting(E_ALL);
header('Content-Type: application/json');

try {
    $quiz = $DB->get_record('quiz', ['id' => $quizid], '*', MUST_EXIST);

    $attempt = $DB->get_record_sql(
        "SELECT id, uniqueid, userid, quiz
           FROM {quiz_attempts}
          WHERE id = ?
            AND quiz = ?",
        [$attemptid, $quizid],
        MUST_EXIST
    );

    $cm = $DB->get_record_sql(
        "SELECT cm.*
           FROM {course_modules} cm
           JOIN {modules} m ON m.id = cm.module
          WHERE m.name = ?
            AND cm.instance = ?
            AND cm.course = ?",
        ['quiz', $quizid, $quiz->course],
        MUST_EXIST
    );

    $context = context_module::instance($cm->id);
    require_capability('mod/quiz:grade', $context);

    $quba = question_engine::load_questions_usage_by_activity($attempt->uniqueid);

    $feedbackhtml = s($feedbacktext);

    $quba->manual_grade($slot, $feedbackhtml, $mark, FORMAT_HTML);
    question_engine::save_questions_usage_by_activity($quba);

    echo json_encode([
        'success' => true,
        'message' => 'Mark and feedback saved successfully.',
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
