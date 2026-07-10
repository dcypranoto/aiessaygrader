<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $ADMIN->add(
        'localplugins',
        new admin_category(
            'local_aiessaygrader_category',
            get_string('pluginname', 'local_aiessaygrader')
        )
    );

    $ADMIN->add(
        'local_aiessaygrader_category',
        new admin_externalpage(
            'local_aiessaygrader_test',
            'AI Essay Grader - Test',
            new moodle_url('/local/aiessaygrader/test.php')
        )
    );

    $ADMIN->add(
        'local_aiessaygrader_category',
        new admin_externalpage(
            'local_aiessaygrader_assignment',
            'AI Essay Grader - Assignment',
            new moodle_url('/local/aiessaygrader/assignment.php')
        )
    );

    $ADMIN->add(
        'local_aiessaygrader_category',
        new admin_externalpage(
            'local_aiessaygrader_quiz',
            'AI Essay Grader - Quiz Essay',
            new moodle_url('/local/aiessaygrader/quiz.php')
        )
    );
}
