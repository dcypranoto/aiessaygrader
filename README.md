# AI Essay Grader

AI Essay Grader is a local Moodle plugin for AI-assisted grading of essay-based learning activities.

This plugin supports:

- Moodle Assignment essay grading
- Moodle Quiz essay question grading
- AI-assisted rubric-based feedback generation
- Teacher-reviewed grade and feedback saving

The plugin is designed with a human-in-the-loop grading approach:

> AI recommends, teacher decides.

## Requirements

- Moodle 5.0 or later
- Moodle AI subsystem enabled
- A configured AI provider that supports text generation
- Generate text action enabled in Moodle AI settings

This plugin does not store an OpenAI API key directly. It uses Moodle's built-in AI provider configuration.

Configure the AI provider in Moodle:

Site administration → General → AI providers

Then enable the Generate text action.

## Installation

Install as a standard Moodle local plugin.

The plugin folder must be:

local/aiessaygrader

When installing from ZIP, the ZIP file must contain:

aiessaygrader/
├── version.php
├── settings.php
├── lang/
└── other plugin files

After installation, visit:

Site administration → Notifications

or run:

php admin/cli/upgrade.php

## Admin menu

After installation, the plugin appears under:

Site administration → Plugins → Local plugins → AI Essay Grader

Available pages:

- AI Essay Grader - Test
- AI Essay Grader - Assignment
- AI Essay Grader - Quiz Essay

## Assignment essay workflow

1. Open AI Essay Grader - Assignment.
2. Select a course.
3. Open an assignment.
4. Open a student submission.
5. Review the student answer.
6. Edit the suggested rubric if needed.
7. Generate an AI response.
8. Review or edit the AI response.
9. Enter the teacher final grade.
10. Save Grade & Feedback.

Only the "Feedback for the student" section is saved to Moodle feedback comments.

## Quiz essay workflow

1. Open AI Essay Grader - Quiz Essay.
2. Select a course.
3. Open a quiz.
4. Open a student attempt.
5. Open an essay question.
6. Review the question text and student answer.
7. Edit the suggested rubric if needed.
8. Generate an AI response.
9. Review or edit the AI response.
10. Enter the teacher final mark.
11. Save Mark & Feedback.

Only the "Feedback for the student" section is saved as the question feedback/comment.

## Security

The plugin uses Moodle permissions:

- Assignment grading requires mod/assign:grade
- Quiz grading requires mod/quiz:grade
- AJAX save endpoints require sesskey validation

## Notes

This plugin is currently an alpha development version.

Recommended next improvements:

- Add plugin-specific capabilities
- Move inline JavaScript to Moodle AMD modules
- Move inline CSS to a stylesheet
- Add audit logging
- Add configurable default rubrics
