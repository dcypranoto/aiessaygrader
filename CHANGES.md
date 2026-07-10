# Change log

## 0.1.0 - 2026-05-26

Initial alpha release.

### Added

- Local plugin structure for Moodle.
- Admin menu under Local plugins.
- Test page for AI grading prompt generation.
- Assignment essay grading workflow.
- Assignment course filter.
- Assignment list page.
- Assignment detail page.
- Submission detail page.
- Student answer display for online text submissions.
- Editable AI-suggested rubric for assignments.
- AI grading prompt generation for assignments.
- Generate AI Response using Moodle AI provider.
- Save Assignment Grade to Moodle.
- Save Assignment Feedback Comments to Moodle.
- Extract only "Feedback for the student" from AI Response.
- Current Moodle grade display.
- Current Feedback Comments display.
- Auto-refresh after saving grade and feedback.
- Quiz Essay grading workflow.
- Quiz course filter.
- Quiz list page.
- Quiz detail page.
- Attempt list with essay grading progress.
- Needs grading badge in Quiz Detail.
- Quiz attempt page.
- Question status, current mark, and max mark display.
- Essay question detail page.
- Question text and student answer display.
- Editable AI-suggested rubric for quiz essay questions.
- AI grading prompt generation for quiz essay questions.
- Generate AI Response for quiz essay questions.
- Save Quiz Essay Mark and Feedback using Moodle Question Engine.
- Current mark and current feedback display for quiz essay questions.

### Technical notes

- AI generation uses Moodle core_ai aiactions generate_text.
- Assignment grade saving uses mod_assign save_grade.
- Assignment feedback comments are stored in assignfeedback_comments.
- Quiz essay grading uses question_engine manual_grade and save_questions_usage_by_activity.
