<?php
// This file is part of Moodle - http://moodle.org/

define('AJAX_SCRIPT', true);

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

require_login();
require_sesskey();

global $DB;

$assignid = required_param('assignid', PARAM_INT);
$userid = required_param('userid', PARAM_INT);
$gradevalue = required_param('grade', PARAM_RAW);
$feedbacktext = optional_param('feedbacktext', '', PARAM_RAW);

@ini_set('display_errors', '0');
@error_reporting(E_ALL);
header('Content-Type: application/json');

try {
    $assignmentrecord = $DB->get_record('assign', ['id' => $assignid], '*', MUST_EXIST);

    $cm = $DB->get_record_sql(
        "SELECT cm.*
           FROM {course_modules} cm
           JOIN {modules} m ON m.id = cm.module
          WHERE m.name = ?
            AND cm.instance = ?
            AND cm.course = ?",
        ['assign', $assignid, $assignmentrecord->course],
        MUST_EXIST
    );

    $course = $DB->get_record('course', ['id' => $assignmentrecord->course], '*', MUST_EXIST);
    $context = context_module::instance($cm->id);

    require_capability('mod/assign:grade', $context);

    $assign = new assign($context, $cm, $course);

    $submission = $DB->get_record_sql(
        "SELECT attemptnumber
           FROM {assign_submission}
          WHERE assignment = ?
            AND userid = ?
            AND latest = 1",
        [$assignid, $userid],
        MUST_EXIST
    );

    $data = new stdClass();
    $data->grade = $gradevalue;
    $data->attemptnumber = $submission->attemptnumber;
    $data->sendstudentnotifications = false;

    $data->assignfeedbackcomments_editor = [
        'text' => format_text($feedbacktext, FORMAT_PLAIN),
        'format' => FORMAT_HTML,
        'itemid' => 0,
    ];

    $assign->save_grade($userid, $data);

    if (trim($feedbacktext) !== '') {
        $grade = $DB->get_record_sql(
            "SELECT id
               FROM {assign_grades}
              WHERE assignment = ?
                AND userid = ?
           ORDER BY attemptnumber DESC, timemodified DESC",
            [$assignid, $userid],
            IGNORE_MULTIPLE
        );

        if ($grade) {
            $existingfeedback = $DB->get_record('assignfeedback_comments', [
                'assignment' => $assignid,
                'grade' => $grade->id,
            ]);

            $feedbackrecord = new stdClass();
            $feedbackrecord->assignment = $assignid;
            $feedbackrecord->grade = $grade->id;
            $feedbackrecord->commenttext = s($feedbacktext);
            $feedbackrecord->commentformat = FORMAT_HTML;

            if ($existingfeedback) {
                $feedbackrecord->id = $existingfeedback->id;
                $DB->update_record('assignfeedback_comments', $feedbackrecord);
            } else {
                $DB->insert_record('assignfeedback_comments', $feedbackrecord);
            }
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Grade and feedback saved successfully.',
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
