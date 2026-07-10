<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

require_login();

global $DB;

$quizid = required_param('quizid', PARAM_INT);
$attemptid = required_param('attemptid', PARAM_INT);
$questionattemptid = required_param('questionattemptid', PARAM_INT);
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

$questionattempt = $DB->get_record_sql(
    "SELECT qa.id AS questionattemptid,
            qa.slot,
            qa.questionid,
            qa.questionsummary,
            qa.responsesummary,
            qa.maxmark,
            q.qtype,
            q.name AS questionname
       FROM {question_attempts} qa
       JOIN {question} q ON q.id = qa.questionid
      WHERE qa.id = ?
        AND qa.questionusageid = ?",
    [$questionattemptid, $attempt->uniqueid],
    MUST_EXIST
);

$coursecontext = context_course::instance($quiz->course);
require_capability('mod/quiz:grade', $coursecontext);

$lateststep = $DB->get_record_sql(
    "SELECT *
       FROM {question_attempt_steps}
      WHERE questionattemptid = ?
   ORDER BY sequencenumber DESC",
    [$questionattemptid],
    IGNORE_MULTIPLE
);

$currentmark = '';
$currentfeedback = '';

if ($lateststep) {
    $markdata = $DB->get_record('question_attempt_step_data', [
        'attemptstepid' => $lateststep->id,
        'name' => '-mark',
    ]);

    if ($markdata && $markdata->value !== '') {
        $currentmark = format_float($markdata->value, 2);
    } else if ($lateststep->fraction !== null) {
        $currentmark = format_float($lateststep->fraction * $questionattempt->maxmark, 2);
    }

    $commentdata = $DB->get_record('question_attempt_step_data', [
        'attemptstepid' => $lateststep->id,
        'name' => '-comment',
    ]);

    if ($commentdata && trim($commentdata->value) !== '') {
        $currentfeedback = $commentdata->value;
    }
}

$PAGE->set_url(new moodle_url('/local/aiessaygrader/quiz_essay.php', [
    'quizid' => $quizid,
    'attemptid' => $attemptid,
    'questionattemptid' => $questionattemptid,
    'courseid' => $courseid,
]));
$PAGE->set_context($coursecontext);
$PAGE->set_title('AI Essay Grader - Quiz Essay Question');
$PAGE->set_heading('AI Essay Grader - Quiz Essay Question');

echo $OUTPUT->header();

echo $OUTPUT->heading('AI Essay Grader - Quiz Essay Question');

echo html_writer::tag('p', html_writer::link(
    new moodle_url('/local/aiessaygrader/quiz_attempt.php', [
        'quizid' => $quizid,
        'attemptid' => $attemptid,
        'courseid' => $quiz->course,
    ]),
    'Back to quiz attempt'
));

echo html_writer::tag('h3', 'Course');
echo html_writer::tag('p', format_string($quiz->coursename));

echo html_writer::tag('h3', 'Quiz');
echo html_writer::tag('p', format_string($quiz->name));

echo html_writer::tag('h3', 'Student');
echo html_writer::tag('p', fullname($attempt) . ' (' . s($attempt->email) . ')');

echo html_writer::tag('h3', 'Question');
echo html_writer::tag('p', 'Slot ' . s($questionattempt->slot) . ' - ' . format_string($questionattempt->questionname));

echo html_writer::tag('h3', 'Question text');
echo html_writer::tag('div', format_text($questionattempt->questionsummary, FORMAT_HTML), [
    'style' => 'border: 1px solid #ddd; padding: 12px; background: #f8f9fa;',
]);

echo html_writer::tag('h3', 'Student answer');
echo html_writer::tag('div', format_text($questionattempt->responsesummary, FORMAT_HTML), [
    'style' => 'border: 1px solid #ddd; padding: 12px; background: #f8f9fa;',
]);

echo html_writer::tag('h3', 'Current mark');
echo html_writer::tag('p', ($currentmark !== '' ? s($currentmark) : 'Not graded yet') . ' / ' . format_float($questionattempt->maxmark, 2));

echo html_writer::tag('h3', 'Current feedback');
if ($currentfeedback !== '') {
    echo html_writer::tag('div', format_text($currentfeedback, FORMAT_HTML), [
        'style' => 'border: 1px solid #ddd; padding: 12px; background: #f8f9fa; max-width:100%; overflow-wrap:break-word;',
    ]);
} else {
    echo html_writer::tag('p', 'No feedback saved yet.');
}

$plainquestion = trim(html_to_text($questionattempt->questionsummary));
$plainanswer = trim(html_to_text($questionattempt->responsesummary));

$rubric = "Concept accuracy: 40%\n";
$rubric .= "Relevance to the question: 25%\n";
$rubric .= "Argument quality and depth: 20%\n";
$rubric .= "Writing clarity: 15%";

$prompt = "You are assisting a Moodle teacher in grading an essay question in a quiz.\n\n";
$prompt .= "Important rule: Do not decide the final grade. Provide a recommendation only.\n";
$prompt .= "The teacher is the final grader. Be fair, consistent, and conservative.\n\n";
$prompt .= "Question text:\n" . $plainquestion . "\n\n";
$prompt .= "Student answer:\n" . $plainanswer . "\n\n";
$prompt .= "Maximum mark for this question:\n" . $questionattempt->maxmark . "\n\n";
$prompt .= "Rubric:\n" . $rubric . "\n\n";
$prompt .= "Return plain text with these sections:\n";
$prompt .= "1. Recommended mark\n";
$prompt .= "2. Score breakdown by rubric criteria\n";
$prompt .= "3. Short justification\n";
$prompt .= "4. Feedback for the student\n";
$prompt .= "5. Notes for the teacher\n";

echo html_writer::empty_tag('hr');

echo html_writer::tag('div',
    html_writer::tag('h4', 'How to use') .
    html_writer::tag('ol',
        html_writer::tag('li', 'Review the question text and student answer.') .
        html_writer::tag('li', 'Edit the suggested rubric if needed.') .
        html_writer::tag('li', 'Review or edit the generated AI grading prompt.') .
        html_writer::tag('li', 'Click Generate AI Response.') .
        html_writer::tag('li', 'Review and edit the AI response if needed.')
    ),
    [
        'style' => 'border: 1px solid #cce5ff; padding: 12px; background: #eef7ff; margin-bottom: 16px;',
    ]
);

echo $OUTPUT->heading('Editable AI-Suggested Rubric', 3);

echo html_writer::tag('textarea', s($rubric), [
    'id' => 'aiessaygrader-rubric',
    'rows' => 6,
    'cols' => 100,
    'data-default-rubric' => s($rubric),
    'style' => 'width:100%; max-width:100%; box-sizing:border-box;',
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
    'data-template-before-rubric' => s("You are assisting a Moodle teacher in grading an essay question in a quiz.\n\nImportant rule: Do not decide the final grade. Provide a recommendation only.\nThe teacher is the final grader. Be fair, consistent, and conservative.\n\nQuestion text:\n" . $plainquestion . "\n\nStudent answer:\n" . $plainanswer . "\n\nMaximum mark for this question:\n" . $questionattempt->maxmark . "\n\nRubric:\n"),
    'data-template-after-rubric' => s("\n\nReturn plain text with these sections:\n1. Recommended mark\n2. Score breakdown by rubric criteria\n3. Short justification\n4. Feedback for the student\n5. Notes for the teacher\n"),
    'style' => 'width:100%; max-width:100%; box-sizing:border-box;',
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
    'onclick' => "navigator.clipboard.writeText(document.getElementById('aiessaygrader-prompt').value); var notice=document.getElementById('aiessaygrader-copy-prompt-notice'); notice.innerText='Copied!'; notice.style.display='inline'; clearTimeout(window.aiessaygraderCopyPromptTimer); window.aiessaygraderCopyPromptTimer=setTimeout(function(){ notice.style.display='none'; notice.innerText=''; }, 10000);",
]);

echo html_writer::span('', 'ml-3 text-success', [
    'id' => 'aiessaygrader-copy-prompt-notice',
    'style' => 'display:none;',
]);

echo html_writer::empty_tag('br');
echo html_writer::empty_tag('br');

echo $OUTPUT->heading('AI Response', 3);

echo html_writer::tag('p', 'Click Generate AI Response to request an AI-assisted grading suggestion. You may edit the response before using it.');

echo html_writer::tag('textarea', '', [
    'id' => 'aiessaygrader-ai-response',
    'rows' => 14,
    'cols' => 100,
    'style' => 'width:100%; max-width:100%; box-sizing:border-box;',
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
    'style' => 'white-space: pre-wrap; border: 1px solid #ddd; padding: 12px; min-height: 120px; background: #f8f9fa; max-width:100%; overflow-wrap:break-word;',
]);

echo html_writer::empty_tag('hr');

echo $OUTPUT->heading('Quiz Essay Mark', 3);

echo html_writer::tag('p', 'Current mark: ' . (($currentmark !== '') ? s($currentmark) : 'Not graded yet') . ' / ' . format_float($questionattempt->maxmark, 2));

echo html_writer::tag('h4', 'Current Feedback');
if ($currentfeedback !== '') {
    echo html_writer::tag('div', format_text($currentfeedback, FORMAT_HTML), [
        'style' => 'border: 1px solid #ddd; padding: 12px; background: #f8f9fa; max-width:100%; overflow-wrap:break-word;',
    ]);
} else {
    echo html_writer::tag('p', 'No feedback saved yet.');
}

echo html_writer::empty_tag('br');

echo html_writer::tag('label', 'Teacher final mark', [
    'for' => 'aiessaygrader-final-mark',
]);

echo html_writer::empty_tag('br');

echo html_writer::empty_tag('input', [
    'type' => 'number',
    'id' => 'aiessaygrader-final-mark',
    'name' => 'finalmark',
    'value' => $currentmark,
    'min' => 0,
    'max' => $questionattempt->maxmark,
    'step' => '0.01',
    'style' => 'width: 200px; max-width: 100%;',
]);

echo html_writer::tag('span', ' / ' . format_float($questionattempt->maxmark, 2), [
    'style' => 'margin-left: 8px;',
]);

echo html_writer::empty_tag('br');
echo html_writer::empty_tag('br');

echo html_writer::tag('button', 'Save Mark & Feedback', [
    'type' => 'button',
    'class' => 'btn btn-primary',
    'onclick' => 'aiessaygraderSaveQuizMark(this);',
]);

echo html_writer::tag('span', '', [
    'id' => 'aiessaygrader-save-mark-notice',
    'class' => 'ml-3 text-muted',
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

    function aiessaygraderSaveQuizMark(btn) {
        var notice = document.getElementById('aiessaygrader-save-mark-notice');
        var mark = document.getElementById('aiessaygrader-final-mark').value;
        var fullresponse = document.getElementById('aiessaygrader-ai-response').value;
        var feedback = aiessaygraderExtractStudentFeedback(fullresponse);

        btn.disabled = true;
        btn.innerText = 'Saving...';
        notice.innerText = 'Saving mark and feedback...';
        notice.className = 'ml-3 text-muted';

        fetch('ajax_save_quiz_mark.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'quizid=' + encodeURIComponent(" . $quizid . ") +
                '&attemptid=' + encodeURIComponent(" . $attemptid . ") +
                '&slot=' + encodeURIComponent(" . $questionattempt->slot . ") +
                '&mark=' + encodeURIComponent(mark) +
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
            btn.innerText = 'Save Mark & Feedback';
        });
    }
");

echo $OUTPUT->footer();
