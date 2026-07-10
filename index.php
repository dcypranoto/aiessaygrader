<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/index.php'));
$PAGE->set_context($context);
$PAGE->set_title(get_string('pluginname', 'local_aiessaygrader'));
$PAGE->set_heading(get_string('pluginname', 'local_aiessaygrader'));

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('pluginname', 'local_aiessaygrader'));

echo html_writer::tag('p', 'AI Essay Grader plugin is installed and accessible.');

echo $OUTPUT->footer();
