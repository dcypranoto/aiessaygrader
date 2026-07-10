<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

global $DB;

$assignid = required_param('assignid', PARAM_INT);
$submissionid = required_param('submissionid', PARAM_INT);
$courseid = optional_param('courseid', 0, PARAM_INT);

$assignment = $DB->get_record_sql(
    "SELECT a.id, a.name, a.intro, a.grade, a.course, c.fullname AS coursename
       FROM {assign} a
       JOIN {course} c ON c.id = a.course
      WHERE a.id = ?",
    [$assignid],
    MUST_EXIST
);

$submission = $DB->get_record_sql(
    "SELECT s.id AS submissionid,
            s.userid,
            s.status,
            s.timemodified,
            u.firstname,
            u.lastname,
            u.email
       FROM {assign_submission} s
       JOIN {user} u ON u.id = s.userid
      WHERE s.id = ?
        AND s.assignment = ?",
    [$submissionid, $assignid],
    MUST_EXIST
);

$coursecontext = context_course::instance($assignment->course);
require_capability('mod/assign:grade', $coursecontext);

$cm = $DB->get_record_sql(
    "SELECT cm.id
       FROM {course_modules} cm
       JOIN {modules} m ON m.id = cm.module
      WHERE m.name = ?
        AND cm.instance = ?
        AND cm.course = ?",
    ['assign', $assignid, $assignment->course],
    MUST_EXIST
);

$onlinetext = $DB->get_record_sql(
    "SELECT onlinetext
       FROM {assignsubmission_onlinetext}
      WHERE submission = ?",
    [$submissionid]
);

$answertext = '';
if ($onlinetext && !empty($onlinetext->onlinetext)) {
    $answertext = $onlinetext->onlinetext;
}

$currentgrade = $DB->get_record_sql(
    "SELECT id, grade, timemodified
       FROM {assign_grades}
      WHERE assignment = ?
        AND userid = ?
   ORDER BY attemptnumber DESC, timemodified DESC",
    [$assignid, $submission->userid],
    IGNORE_MULTIPLE
);

$PAGE->set_url(new moodle_url('/local/aiessaygrader/submission_detail.php', [
    'assignid' => $assignid,
    'submissionid' => $submissionid,
    'courseid' => $courseid,
]));
$PAGE->set_context($coursecontext);
$PAGE->set_title('AI Essay Grader - Submission Detail');
$PAGE->set_heading('AI Essay Grader - Submission Detail');

echo $OUTPUT->header();

echo html_writer::tag('style', '
    .aiessaygrader-section {
        max-width: 100%;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    .aiessaygrader-box {
        border: 1px solid #ddd;
        padding: 12px;
        background: #f8f9fa;
        max-width: 100%;
        overflow-wrap: break-word;
        word-wrap: break-word;
        white-space: normal;
        box-sizing: border-box;
    }

    .aiessaygrader-info-box {
        border: 1px solid #cce5ff;
        padding: 12px;
        background: #eef7ff;
        margin-bottom: 16px;
        max-width: 100%;
        overflow-wrap: break-word;
        word-wrap: break-word;
        box-sizing: border-box;
    }

    textarea#aiessaygrader-rubric,
    textarea#aiessaygrader-prompt,
    textarea#aiessaygrader-ai-response {
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        white-space: pre-wrap;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    #aiessaygrader-ai-response-preview {
        max-width: 100%;
        overflow-wrap: break-word;
        word-wrap: break-word;
        white-space: pre-wrap;
        box-sizing: border-box;
    }
');

echo $OUTPUT->heading('AI Essay Grader - Submission Detail');

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/local/aiessaygrader/assignment_detail.php', ['assignid' => $assignid, 'courseid' => $courseid]),
    'Back to assignment detail'
));

echo html_writer::tag('h3', 'Course');
echo html_writer::tag('p', format_string($assignment->coursename));

echo html_writer::tag('h3', 'Assignment');
echo html_writer::tag('p', format_string($assignment->name));

echo html_writer::tag('h3', 'Student');
echo html_writer::tag('p', fullname($submission) . ' (' . s($submission->email) . ')');

echo html_writer::tag('h3', 'Status');
echo html_writer::tag('p', s($submission->status));

echo html_writer::tag('h3', 'Student answer');

if (empty($answertext)) {
    echo $OUTPUT->notification('No online text answer found for this submission.', 'notifymessage');
} else {
    echo html_writer::tag('div', format_text($answertext, FORMAT_HTML), [
        'style' => 'border: 1px solid #ddd; padding: 12px; background: #f8f9fa;',
    ]);
}

if (!empty($answertext)) {
    $plainintro = trim(html_to_text($assignment->intro));
    $plainanswer = trim(html_to_text($answertext));

    $rubric = "Concept accuracy: 40%\n";
    $rubric .= "Relevance to the assignment question: 25%\n";
    $rubric .= "Argument quality and depth: 20%\n";
    $rubric .= "Writing clarity: 15%";

    $prompt = "You are assisting a Moodle teacher in grading an essay assignment.\n\n";
    $prompt .= "Important rule: Do not decide the final grade. Provide a recommendation only.\n";
    $prompt .= "The teacher is the final grader. Be fair, consistent, and conservative.\n\n";
    $prompt .= "Assignment instruction:\n" . $plainintro . "\n\n";
    $prompt .= "Student answer:\n" . $plainanswer . "\n\n";
    $prompt .= "Maximum grade:\n" . $assignment->grade . "\n\n";
    $prompt .= "Rubric:\n" . $rubric . "\n\n";
    $prompt .= "Return plain text with these sections:\n";
    $prompt .= "1. Recommended score\n";
    $prompt .= "2. Score breakdown by rubric criteria\n";
    $prompt .= "3. Short justification\n";
    $prompt .= "4. Feedback for the student\n";
    $prompt .= "5. Notes for the teacher\n";

    echo html_writer::empty_tag('hr');

    echo html_writer::tag('div',
        html_writer::tag('h4', 'How to use') .
        html_writer::tag('ol',
            html_writer::tag('li', 'Review the student answer.') .
            html_writer::tag('li', 'Edit the suggested rubric if needed.') .
            html_writer::tag('li', 'Review or edit the generated AI grading prompt.') .
            html_writer::tag('li', 'Click Generate AI Response.') .
            html_writer::tag('li', 'Review and edit the AI response if needed.') .
            html_writer::tag('li', 'Copy the AI response into Moodle grading.')
        ),
        [
            'style' => 'border: 1px solid #cce5ff; padding: 12px; background: #eef7ff; margin-bottom: 16px;',
        ]
    );

    echo $OUTPUT->heading('Editable AI-Suggested Rubric', 3);

    echo html_writer::tag('p', 'Review and edit this pre-defined rubric before copying the AI grading prompt.');

    echo html_writer::tag('textarea', s($rubric), [
        'id' => 'aiessaygrader-rubric',
        'rows' => 6,
        'cols' => 100,
        'data-default-rubric' => s($rubric),
    ]);

    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

    echo html_writer::tag('button', 'Reset Rubric', [
        'type' => 'button',
        'class' => 'btn btn-secondary',
        'onclick' => "document.getElementById('aiessaygrader-rubric').value=document.getElementById('aiessaygrader-rubric').dataset.defaultRubric; aiessaygraderUpdatePrompt();",
    ]);

    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

    echo $OUTPUT->heading('Generated AI Grading Prompt', 3);

    echo html_writer::tag('textarea', s($prompt), [
        'id' => 'aiessaygrader-prompt',
        'rows' => 18,
        'cols' => 100,
        'readonly' => 'readonly',
        'data-template-before-rubric' => s("You are assisting a Moodle teacher in grading an essay assignment.\n\nImportant rule: Do not decide the final grade. Provide a recommendation only.\nThe teacher is the final grader. Be fair, consistent, and conservative.\n\nAssignment instruction:\n" . $plainintro . "\n\nStudent answer:\n" . $plainanswer . "\n\nMaximum grade:\n" . $assignment->grade . "\n\nRubric:\n"),
        'data-template-after-rubric' => s("\n\nReturn plain text with these sections:\n1. Recommended score\n2. Score breakdown by rubric criteria\n3. Short justification\n4. Feedback for the student\n5. Notes for the teacher\n"),
    ]);

    echo html_writer::tag('script', "
        function aiessaygraderUpdatePrompt() {
            var rubric = document.getElementById('aiessaygrader-rubric').value;
            var prompt = document.getElementById('aiessaygrader-prompt');
            prompt.value = prompt.dataset.templateBeforeRubric + rubric + prompt.dataset.templateAfterRubric;
        }
        document.getElementById('aiessaygrader-rubric').addEventListener('input', aiessaygraderUpdatePrompt);
    ");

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

    echo html_writer::tag('p', 'Click Generate AI Response to request an AI-assisted grading suggestion. You may edit the response before copying it into Moodle grading.');

    echo html_writer::tag('textarea', '', [
        'id' => 'aiessaygrader-ai-response',
        'name' => 'airesponse',
        'rows' => 14,
        'cols' => 100,
        'placeholder' => 'Paste AI response here...',
    ]);

    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

    echo html_writer::tag('button', 'Generate AI Response', [
        'type' => 'button',
        'class' => 'btn btn-primary',
        'onclick' => "var btn=this; var prompt=document.getElementById('aiessaygrader-prompt').value; var response=document.getElementById('aiessaygrader-ai-response'); var preview=document.getElementById('aiessaygrader-ai-response-preview'); btn.disabled=true; btn.innerText='Generating...'; preview.innerText='Generating AI response, please wait...'; fetch('ajax_generate.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'contextid=' + encodeURIComponent(" . $coursecontext->id . ") + '&prompttext=' + encodeURIComponent(prompt)}).then(function(r){return r.json();}).then(function(data){ if(data.success){ response.value=data.generatedcontent; preview.innerText=data.generatedcontent; } else { preview.innerText='AI generation failed: ' + data.error; } }).catch(function(error){ preview.innerText='Request failed: ' + error; }).finally(function(){ btn.disabled=false; btn.innerText='Generate AI Response'; });",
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

    echo html_writer::empty_tag('hr');

    echo $OUTPUT->heading('Moodle Assignment Grade', 3);

    $gradevalue = '';
    $gradelastmodified = '-';

    if ($currentgrade && $currentgrade->grade >= 0) {
        $gradevalue = format_float($currentgrade->grade, 2);
        $gradelastmodified = userdate($currentgrade->timemodified);
    }

    echo html_writer::tag('p', 'Current Moodle grade: ' . ($gradevalue !== '' ? s($gradevalue) : 'Not graded yet'));
    echo html_writer::tag('p', 'Last modified: ' . s($gradelastmodified));

    $currentfeedbacktext = '';

    if ($currentgrade && !empty($currentgrade->id)) {
        $currentfeedback = $DB->get_record('assignfeedback_comments', [
            'assignment' => $assignid,
            'grade' => $currentgrade->id,
        ]);

        if ($currentfeedback && trim($currentfeedback->commenttext) !== '') {
            $currentfeedbacktext = $currentfeedback->commenttext;
        }
    }

    echo html_writer::tag('h4', 'Current Feedback Comments');

    if ($currentfeedbacktext !== '') {
        echo html_writer::tag('div', format_text($currentfeedbacktext, FORMAT_HTML), [
            'class' => 'aiessaygrader-box',
        ]);
    } else {
        echo html_writer::tag('p', 'No feedback comments saved yet.');
    }

    echo html_writer::empty_tag('br');

    echo html_writer::tag('label', 'Teacher final grade', [
        'for' => 'aiessaygrader-final-grade',
    ]);

    echo html_writer::empty_tag('br');

    echo html_writer::empty_tag('input', [
        'type' => 'number',
        'id' => 'aiessaygrader-final-grade',
        'name' => 'finalgrade',
        'value' => $gradevalue,
        'min' => 0,
        'max' => $assignment->grade,
        'step' => '0.01',
        'style' => 'width: 200px; max-width: 100%;',
    ]);

    echo html_writer::tag('span', ' / ' . s($assignment->grade), [
        'style' => 'margin-left: 8px;',
    ]);

    echo html_writer::empty_tag('br');
    echo html_writer::empty_tag('br');

    echo html_writer::tag('button', 'Save Grade & Feedback', [
        'type' => 'button',
        'class' => 'btn btn-primary',
        'onclick' => 'aiessaygraderSaveGrade(this);',
    ]);

    echo html_writer::tag('script', "
        function aiessaygraderExtractStudentFeedback(full) {
            var text = full || '';
            var startMatch = text.match(/(?:^|\\n)\\s*4\\.\\s*Feedback for the student\\s*:?\\s*/i);
            if (!startMatch) {
                startMatch = text.match(/(?:^|\\n)\\s*Feedback for the student\\s*:?\\s*/i);
            }
            if (!startMatch) {
                return text.trim();
            }

            var startIndex = startMatch.index + startMatch[0].length;
            var remaining = text.substring(startIndex);
            var endMatch = remaining.match(/(?:^|\\n)\\s*5\\.\\s*Notes for the teacher\\s*:?/i);
            if (!endMatch) {
                endMatch = remaining.match(/(?:^|\\n)\\s*Notes for the teacher\\s*:?/i);
            }

            if (endMatch) {
                return remaining.substring(0, endMatch.index).trim();
            }

            return remaining.trim();
        }

        function aiessaygraderSaveGrade(btn) {
            var notice = document.getElementById('aiessaygrader-save-grade-notice');
            var grade = document.getElementById('aiessaygrader-final-grade').value;
            var fullresponse = document.getElementById('aiessaygrader-ai-response').value;
            var feedback = aiessaygraderExtractStudentFeedback(fullresponse);

            btn.disabled = true;
            btn.innerText = 'Saving...';
            notice.innerText = 'Saving grade and feedback...';
            notice.className = 'ml-3 text-muted';

            fetch('ajax_save_grade.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'assignid=' + encodeURIComponent(" . $assignid . ") +
                    '&userid=' + encodeURIComponent(" . $submission->userid . ") +
                    '&grade=' + encodeURIComponent(grade) +
                    '&feedbacktext=' + encodeURIComponent(feedback) +
                    '&sesskey=' + encodeURIComponent('" . sesskey() . "')
            }).then(function(r) {
                return r.json();
            }).then(function(data) {
                if (data.success) {
                    notice.innerText = data.message + ' Refreshing page...';
                    notice.className = 'ml-3 text-success';
                    setTimeout(function(){ window.location.href = window.location.href; }, 1200);
                } else {
                    notice.innerText = 'Save failed: ' + data.message;
                    notice.className = 'ml-3 text-danger';
                }
            }).catch(function(error) {
                notice.innerText = 'Request failed: ' + error;
                notice.className = 'ml-3 text-danger';
            }).finally(function() {
                btn.disabled = false;
                btn.innerText = 'Save Grade & Feedback';
            });
        }
    ");

    echo html_writer::tag('span', '', [
        'id' => 'aiessaygrader-save-grade-notice',
        'class' => 'ml-3 text-muted',
    ]);
}

echo $OUTPUT->footer();
