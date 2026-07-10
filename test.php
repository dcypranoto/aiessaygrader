<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/test.php'));
$PAGE->set_context($context);
$PAGE->set_title('AI Essay Grader Test');
$PAGE->set_heading('AI Essay Grader Test');

$question = optional_param('question', '', PARAM_TEXT);
$answer = optional_param('answer', '', PARAM_TEXT);
$maxscore = optional_param('maxscore', 100, PARAM_INT);
$rubric = optional_param('rubric', '', PARAM_TEXT);

echo $OUTPUT->header();

echo $OUTPUT->heading('AI Essay Grader Test');

echo html_writer::tag('p', 'Use this page to prepare an AI-assisted grading prompt, review the AI response, and copy the feedback for Moodle grading.');

echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => new moodle_url('/local/aiessaygrader/test.php'),
]);

echo html_writer::tag('label', 'Essay question');
echo html_writer::empty_tag('br');
echo html_writer::tag('textarea', s($question), [
    'name' => 'question',
    'rows' => 5,
    'cols' => 100,
]);
echo html_writer::empty_tag('br');
echo html_writer::empty_tag('br');

echo html_writer::tag('label', 'Student answer');
echo html_writer::empty_tag('br');
echo html_writer::tag('textarea', s($answer), [
    'name' => 'answer',
    'rows' => 8,
    'cols' => 100,
]);
echo html_writer::empty_tag('br');
echo html_writer::empty_tag('br');

echo html_writer::tag('label', 'Maximum score');
echo html_writer::empty_tag('br');
echo html_writer::empty_tag('input', [
    'type' => 'number',
    'name' => 'maxscore',
    'value' => $maxscore,
    'min' => 1,
    'max' => 100,
]);
echo html_writer::empty_tag('br');
echo html_writer::empty_tag('br');

echo html_writer::tag('label', 'Rubric');
echo html_writer::empty_tag('br');
echo html_writer::tag('textarea', s($rubric), [
    'name' => 'rubric',
    'rows' => 6,
    'cols' => 100,
]);
echo html_writer::empty_tag('br');
echo html_writer::empty_tag('br');

echo html_writer::empty_tag('input', [
    'type' => 'submit',
    'value' => 'Prepare AI grading prompt',
    'class' => 'btn btn-primary',
]);

echo html_writer::end_tag('form');

if ($question && $answer) {
    $prompt = "You are assisting a Moodle teacher in grading an essay answer.\n\n";
    $prompt .= "Important rule: Do not decide the final grade. Provide a recommendation only.\n\n";
    $prompt .= "Essay question:\n" . $question . "\n\n";
    $prompt .= "Student answer:\n" . $answer . "\n\n";
    $prompt .= "Maximum score:\n" . $maxscore . "\n\n";
    $prompt .= "Rubric:\n" . $rubric . "\n\n";
    $prompt .= "Return plain text with these sections:\n";
    $prompt .= "1. Recommended score\n";
    $prompt .= "2. Score breakdown by rubric criteria\n";
    $prompt .= "3. Short justification\n";
    $prompt .= "4. Feedback for the student\n";
    $prompt .= "5. Notes for the teacher\n";

    echo $OUTPUT->heading('Generated Prompt', 3);

    echo html_writer::tag('textarea', s($prompt), [
        'id' => 'aiessaygrader-prompt',
        'rows' => 18,
        'cols' => 100,
        'readonly' => 'readonly',
    ]);

    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

    echo html_writer::tag('button', 'Copy Prompt', [
        'type' => 'button',
        'class' => 'btn btn-secondary',
        'onclick' => "navigator.clipboard.writeText(document.getElementById('aiessaygrader-prompt').value); var notice=document.getElementById('aiessaygrader-copy-notice'); notice.innerText='Copied!'; notice.style.display='inline'; clearTimeout(window.aiessaygraderCopyTimer); window.aiessaygraderCopyTimer=setTimeout(function(){ notice.style.display='none'; notice.innerText=''; }, 10000);",
    ]);

    echo html_writer::span('', 'ml-3 text-success', [
        'id' => 'aiessaygrader-copy-notice',
        'style' => 'display:none;',
    ]);

    echo html_writer::empty_tag('hr');

    echo $OUTPUT->heading('AI Response', 3);

    echo html_writer::tag('p', 'Paste the AI-generated grading response here for review.');

    echo html_writer::tag('textarea', '', [
        'id' => 'aiessaygrader-ai-response',
        'name' => 'airesponse',
        'rows' => 14,
        'cols' => 100,
        'placeholder' => 'Paste AI response here...',
    ]);

    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

    echo html_writer::tag('button', 'Preview AI Response', [
        'type' => 'button',
        'class' => 'btn btn-primary',
        'onclick' => "var value=document.getElementById('aiessaygrader-ai-response').value; document.getElementById('aiessaygrader-ai-response-preview').innerText=value;",
    ]);

    echo html_writer::span(' ', '');

    echo html_writer::tag('button', 'Copy AI Response', [
        'type' => 'button',
        'class' => 'btn btn-secondary',
        'onclick' => "navigator.clipboard.writeText(document.getElementById('aiessaygrader-ai-response').value); var notice=document.getElementById('aiessaygrader-ai-response-copy-notice'); notice.innerText='Copied!'; notice.style.display='inline'; clearTimeout(window.aiessaygraderResponseCopyTimer); window.aiessaygraderResponseCopyTimer=setTimeout(function(){ notice.style.display='none'; notice.innerText=''; }, 10000);",
    ]);

    echo html_writer::span('', 'ml-3 text-success', [
        'id' => 'aiessaygrader-ai-response-copy-notice',
        'style' => 'display:none;',
    ]);

    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

    echo html_writer::tag('div', '', [
        'id' => 'aiessaygrader-ai-response-preview',
        'style' => 'white-space: pre-wrap; border: 1px solid #ddd; padding: 12px; min-height: 120px; background: #f8f9fa;',
    ]);
}

echo $OUTPUT->footer();
