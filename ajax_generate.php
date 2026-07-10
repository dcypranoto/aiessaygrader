<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

global $USER;

$contextid = required_param('contextid', PARAM_INT);
$prompttext = required_param('prompttext', PARAM_RAW);

$context = \core\context::instance_by_id($contextid);
require_capability('moodle/course:manageactivities', $context);

header('Content-Type: application/json');

try {
    $action = new \core_ai\aiactions\generate_text(
        contextid: $contextid,
        userid: $USER->id,
        prompttext: $prompttext,
    );

    $manager = \core\di::get(\core_ai\manager::class);
    $response = $manager->process_action($action);

    echo json_encode([
        'success' => $response->get_success(),
        'generatedcontent' => $response->get_response_data()['generatedcontent'] ?? '',
        'finishreason' => $response->get_response_data()['finishreason'] ?? '',
        'errorcode' => $response->get_errorcode(),
        'error' => $response->get_errormessage(),
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'generatedcontent' => '',
        'finishreason' => '',
        'errorcode' => 1,
        'error' => $e->getMessage(),
    ]);
}
