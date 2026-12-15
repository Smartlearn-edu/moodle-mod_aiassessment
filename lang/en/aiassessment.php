<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for mod_aiassessment.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin naming & general.
$string['pluginname'] = 'AI Assessment';
$string['modulename'] = 'AI Assessment';
$string['modulename_help'] = 'The AI Assessment activity allows teachers to create interactive conversational evaluations. Instead of static quizzes, an AI examiner engages the student in an oral examination, viva voce, or scenario-based dialogue grounded in a teacher-defined subject and reference documents, and evaluates the student against a grading rubric.';
$string['modulenameplural'] = 'AI Assessments';
$string['pluginadministration'] = 'AI Assessment administration';

// Capabilities.
$string['aiassessment:addinstance'] = 'Add a new AI assessment activity';
$string['aiassessment:view'] = 'View AI assessment activity';
$string['aiassessment:submit'] = 'Participate and submit an AI assessment attempt';
$string['aiassessment:grade'] = 'Grade and review AI assessment attempts';
$string['aiassessment:manageattempts'] = 'Manage and delete AI assessment attempts';

// Settings - Site Admin.
$string['settings_header_ai'] = 'AI Provider Configuration';
$string['settings_header_ai_desc'] = 'Select and configure the default AI engine used for student dialogues and automated rubric evaluation.';
$string['provider'] = 'Default AI provider';
$string['provider_desc'] = 'Choose how AI requests are processed: Moodle Core AI (Moodle 4.5+), local_aihub plugin, or an external n8n webhook.';
$string['provider_default'] = 'Auto-detect best available provider';
$string['provider_core_ai'] = 'Moodle Core AI subsystem';
$string['provider_aihub'] = 'AI Hub plugin (local_aihub)';
$string['provider_n8n'] = 'n8n Webhook / Automation';

$string['coreai_fallback'] = 'Core AI fallback';
$string['coreai_fallback_desc'] = 'If the selected provider is unavailable or fails, fallback to Moodle Core AI if enabled.';
$string['fallback_disabled'] = 'Disabled (Strict)';
$string['fallback_enabled'] = 'Enabled';

$string['n8n_settings'] = 'n8n Webhook Settings';
$string['n8n_webhook_url'] = 'n8n Webhook URL';
$string['n8n_webhook_url_desc'] = 'The complete URL of your n8n workflow webhook that processes conversation and evaluation requests.';
$string['n8n_auth_token'] = 'n8n Authentication Token';
$string['n8n_auth_token_desc'] = 'Optional Bearer token or API key for authenticating with your n8n webhook.';
$string['n8n_header_name'] = 'n8n Header Name';
$string['n8n_header_name_desc'] = 'The HTTP header name for passing the authentication token (default: Authorization).';
$string['n8n_timeout'] = 'n8n Request Timeout (seconds)';
$string['n8n_timeout_desc'] = 'Maximum time to wait for a response from the n8n webhook (default: 45 seconds).';

$string['settings_header_defaults'] = 'Activity Defaults';
$string['default_ending_mode'] = 'Default dialogue ending mode';
$string['default_ending_mode_desc'] = 'The default condition under which a student dialogue concludes and transitions to grading.';
$string['default_min_turns'] = 'Default minimum turns';
$string['default_min_turns_desc'] = 'Minimum student responses before submission is permitted.';
$string['default_max_turns'] = 'Default maximum turns';
$string['default_max_turns_desc'] = 'Maximum student responses before the conversation automatically ends.';

// Settings - Activity Form (mod_form.php).
$string['prompt_settings'] = 'Assessment Prompt & AI Persona';
$string['prompt'] = 'Assessment topic & instructions';
$string['prompt_help'] = 'Define the core subject, learning outcomes, and topic for this assessment. The AI will formulate its examination questions and dialogue around this topic.';
$string['examiner_persona'] = 'Examiner persona instructions';
$string['examiner_persona_help'] = 'Specify the tone and roleplay behavior of the AI (e.g., "A rigorous university professor testing database design", "A supportive Socratic tutor probing foundational concepts", or "A senior technical recruiter").';
$string['rubric'] = 'Evaluation criteria & rubric';
$string['rubric_help'] = 'List the criteria and weightings used to assess the student (e.g., "1. Technical accuracy (40%), 2. Problem-solving reasoning (30%), 3. Clarity of explanation (30%)"). The AI evaluator will score the student against these specific criteria upon completion.';

$string['opening_mode'] = 'First question generation';
$string['opening_mode_help'] = 'Choose whether the AI generates the initial opening question dynamically based on the prompt/document, or if you want to write a custom opening message.';
$string['opening_ai_generated'] = 'AI generates dynamic opening question';
$string['opening_custom'] = 'Custom opening question written by teacher';
$string['custom_opening'] = 'Custom opening message';
$string['custom_opening_help'] = 'The first message the student will see from the AI when beginning the assessment.';

$string['dialogue_flow_settings'] = 'Dialogue Flow & Ending Rules';
$string['ending_mode'] = 'Dialogue conclusion rule';
$string['ending_mode_help'] = 'Select how the assessment dialogue reaches completion:
- Fixed turns: The assessment automatically concludes after a fixed number of student responses.
- Student-triggered: The student can click "Finish & Submit for Grading" once the minimum turn threshold is met.
- AI-driven: The AI examiner determines when sufficient understanding has been demonstrated and concludes the interview.';
$string['ending_fixed_turns'] = 'Fixed turns (Strict turn count)';
$string['ending_student_submit'] = 'Student-triggered (Submit button enabled after min turns)';
$string['ending_ai_driven'] = 'AI-driven conclusion (Adaptive)';

$string['min_turns'] = 'Minimum student turns';
$string['min_turns_help'] = 'The minimum number of responses the student must provide before they are allowed to submit.';
$string['max_turns'] = 'Maximum student turns';
$string['max_turns_help'] = 'The maximum number of responses permitted. Once reached, the dialogue automatically finishes and proceeds to grading.';

$string['document_settings'] = 'Reference Material & Documents (PDF / DOCX)';
$string['reference_files'] = 'Attached reference document';
$string['reference_files_help'] = 'Upload a PDF or Word document (.docx) such as a case study, article, or problem sheet. The plugin will extract the text and ground the AI examination strictly in this document.';
$string['enable_doc_context'] = 'Ground discussion in attached document';
$string['enable_doc_context_help'] = 'When enabled, the extracted text from the attached document is included in the AI context.';

$string['attempts_settings'] = 'Attempts & Grading Method';
$string['maxattempts'] = 'Grading attempts allowed';
$string['maxattempts_help'] = 'The number of attempts a student is allowed to undertake.';
$string['unlimited'] = 'Unlimited';
$string['gradingmethod'] = 'Grading method';
$string['gradingmethod_help'] = 'When multiple attempts are allowed, specify which attempt score is pushed to the Moodle Gradebook: Highest grade, Average of all attempts, or the Latest attempt.';
$string['gradingmethod_highest'] = 'Highest attempt';
$string['gradingmethod_latest'] = 'Latest attempt';
$string['gradingmethod_average'] = 'Average of attempts';

// Student Chat & Assessment Interface.
$string['start_assessment'] = 'Start Assessment';
$string['resume_assessment'] = 'Resume Active Assessment';
$string['retake_assessment'] = 'Retake Assessment';
$string['instructions_title'] = 'Assessment Instructions';
$string['attempt_number_badge'] = 'Attempt {$a->current} of {$a->max}';
$string['unlimited_badge'] = 'Attempt {$a->current} (Unlimited)';
$string['turns_badge'] = 'Turn {$a->current} / {$a->max}';
$string['min_turns_remaining'] = 'Provide at least {$a} more response(s) to enable submission.';
$string['submit_assessment_btn'] = 'Finish & Submit for Grading';
$string['submit_confirm_title'] = 'Submit Assessment?';
$string['submit_confirm_message'] = 'Are you sure you want to finish the dialogue and submit your responses for evaluation? This will conclude this attempt and calculate your final grade.';
$string['type_message_placeholder'] = 'Type your response here... (Press Enter to send, Shift+Enter for new line)';
$string['send_btn'] = 'Send';
$string['ai_typing'] = 'AI Examiner is formulating a response...';
$string['evaluating_title'] = 'Evaluating Your Assessment';
$string['evaluating_desc'] = 'Please wait while the AI analyzes your conversation history and grades your responses against the evaluation rubric...';

// Evaluation Results View.
$string['results_title'] = 'Assessment Results & Feedback';
$string['score_achieved'] = 'Your Score: {$a->grade} / {$a->max} ({$a->percent}%)';
$string['pass_badge'] = 'Passed';
$string['fail_badge'] = 'Did Not Pass';
$string['rubric_breakdown_title'] = 'Evaluation Criteria Breakdown';
$string['strengths_title'] = 'Key Strengths';
$string['improvements_title'] = 'Areas for Improvement';
$string['feedback_summary_title'] = 'Overall Assessment Summary';
$string['teacher_override_notice'] = 'This grade was reviewed and updated by your instructor.';
$string['teacher_feedback_title'] = 'Instructor Feedback';
$string['transcript_title'] = 'Verbatim Dialogue Transcript';
$string['export_pdf_btn'] = 'Download Assessment Report (PDF)';

// Teacher Dashboard & Grading.
$string['teacher_dashboard_title'] = 'Student Attempts & Grading Overview';
$string['total_attempts'] = 'Total Attempts';
$string['graded_attempts'] = 'Graded Attempts';
$string['in_progress_attempts'] = 'In Progress';
$string['average_grade'] = 'Average Grade';
$string['student_name'] = 'Student';
$string['attempt_num'] = 'Attempt #';
$string['status'] = 'Status';
$string['grade_display'] = 'Grade';
$string['date_submitted'] = 'Submitted Date';
$string['actions'] = 'Actions';
$string['view_transcript'] = 'Review Attempt';
$string['override_grade'] = 'Override Grade';
$string['override_grade_title'] = 'Teacher Grade Moderation';
$string['override_grade_desc'] = 'You can modify the grade and provide customized instructor feedback. Changes will automatically update the Moodle Gradebook.';
$string['new_grade'] = 'Adjusted Grade';
$string['new_feedback'] = 'Instructor Feedback';
$string['save_grade_override'] = 'Save & Update Gradebook';
$string['override_success'] = 'Grade successfully updated in Moodle Gradebook.';

// Error Strings.
$string['error_no_active_attempt'] = 'No active assessment attempt found.';
$string['error_max_turns_reached'] = 'You have reached the maximum number of turns for this assessment. Please submit your attempt.';
$string['error_max_attempts_reached'] = 'You have reached the maximum number of permitted attempts.';
$string['error_min_turns_not_met'] = 'You must complete at least {$a} turns before submitting.';
$string['error_ai_service'] = 'The AI service encountered an error: {$a}';
$string['error_aihub_required'] = 'The AI Hub plugin (local_aihub) is required but not installed or enabled.';
$string['error_n8n_not_configured'] = 'The n8n webhook URL is not configured in site administration.';
$string['error_n8n_request_failed'] = 'n8n webhook request failed: {$a}';
$string['error_n8n_invalid_response'] = 'Received an invalid or empty response from the n8n webhook.';
$string['error_empty_message'] = 'Please enter a response before sending.';
$string['error_submission_failed'] = 'Failed to submit and grade the assessment attempt: {$a}';

// Privacy API Strings.
$string['privacy:metadata:aiassessment'] = 'Information about the AI assessment activity settings.';
$string['privacy:metadata:aiassessment_attempts'] = 'Stores user attempt data, grades, and AI evaluation feedback.';
$string['privacy:metadata:aiassessment_attempts:userid'] = 'The ID of the student who completed the attempt.';
$string['privacy:metadata:aiassessment_attempts:raw_grade'] = 'The raw AI-calculated grade.';
$string['privacy:metadata:aiassessment_attempts:final_grade'] = 'The final grade recorded for the attempt.';
$string['privacy:metadata:aiassessment_attempts:feedback_summary'] = 'The AI-generated feedback summary.';
$string['privacy:metadata:aiassessment_attempts:rubric_breakdown'] = 'Detailed scoring breakdown against the rubric.';
$string['privacy:metadata:aiassessment_messages'] = 'Stores the verbatim conversation messages between the student and the AI.';
$string['privacy:metadata:aiassessment_messages:role'] = 'The sender of the message (student or AI examiner).';
$string['privacy:metadata:aiassessment_messages:content'] = 'The text content of the message.';
$string['privacy:metadata:ai_external'] = 'Student dialogue responses and the assessment rubric are transmitted to the configured AI engine (Core AI, AI Hub, or n8n) to facilitate the interactive exam and generate evaluation results.';
$string['privacy:metadata:aiassessment_attempts:teacher_id'] = 'The ID of the instructor who applied a manual grade override.';
$string['privacy:metadata:aiassessment_attempts:teacher_feedback'] = 'Custom instructor feedback recorded during grade moderation.';
$string['privacy:metadata:aiassessment_attempts:strengths'] = 'The strengths identified by the AI evaluator.';
$string['privacy:metadata:aiassessment_attempts:improvements'] = 'The areas for improvement identified by the AI evaluator.';
$string['privacy:metadata:aiassessment_attempts:timecompleted'] = 'The timestamp when the attempt was completed and graded.';

// Cache, Reset & Hardening Strings.
$string['cachedef_document_text'] = 'Cached extracted text from reference documents';
$string['error_invalid_grade_range'] = 'The grade must be between 0 and {$a}.';
$string['error_min_turns_exceeds_max'] = 'Minimum turns cannot exceed maximum turns ({$a}).';
$string['fixed_turns_closing'] = 'Thank you for your responses. The dialogue is now complete and your assessment is being evaluated.';
$string['grading_failed_notice'] = 'Automatic AI evaluation encountered a temporary error. Your conversation has been saved safely. Please retry grading or contact your instructor.';
$string['retry_grading_btn'] = 'Retry Evaluation';
$string['teacher_preview_notice'] = 'You are viewing this activity as an instructor. Use the Student Attempts & Grading Overview tab to review student submissions.';
$string['role_examiner'] = 'AI Examiner';
$string['role_student'] = 'You';
$string['reset_attempts'] = 'Delete all AI assessment attempts and dialogue transcripts';
$string['reset_attempts_removed'] = 'All AI assessment attempts and transcripts removed';
$string['default_examiner_persona'] = 'You are an academic examiner conducting an oral exam (viva voce). Your tone is encouraging yet rigorous. Ask probing questions one at a time. Challenge assumptions politely and verify depth of understanding.';
$string['default_rubric'] = "1. Conceptual Understanding (40%): Demonstrates accurate knowledge of core concepts.\n2. Critical Thinking & Reasoning (30%): Analyzes problems logically and justifies assertions.\n3. Application & Synthesis (30%): Relates principles to real-world scenarios or concrete examples.";
$string['back_to_attempts'] = 'Back to Attempts List';
$string['no_attempts_yet'] = 'No student attempts recorded yet.';
$string['unknown_user'] = 'Unknown user';
$string['in_progress_label'] = 'In progress';
$string['grade_overridden_tooltip'] = 'Grade overridden by instructor';
$string['ending_help_fixed'] = 'Oral exam finishes automatically after {$a} responses.';
$string['ending_help_student'] = 'Provide at least {$a} responses to enable the submission button.';
$string['ending_help_ai'] = 'The AI examiner will conclude the assessment once your understanding is sufficiently demonstrated.';
$string['format_label'] = 'Assessment Format';
$string['format_value'] = 'Interactive AI Oral Dialogue';
$string['max_turns_label'] = 'Maximum Turns';
$string['min_turns_label'] = 'Minimum Required';
$string['attempts_allowed_label'] = 'Attempts Allowed';
$string['max_grade_label'] = 'Max Grade';
$string['points_unit'] = 'points';
$string['exchanges_unit'] = 'exchanges';
$string['responses_unit'] = 'responses before submitting';
$string['reference_doc_active'] = 'Reference Document Active';
$string['continue_btn'] = 'Continue';
$string['completed_on'] = 'Completed on {$a}';
$string['out_of_points'] = 'out of {$a->max} points ({$a->percent}%)';
$string['messages_count'] = '{$a} messages';
$string['print_save_pdf'] = 'Print / Save as PDF';
$string['report_title_suffix'] = 'Assessment Report';
$string['score_percentage_label'] = 'Score Percentage';
$string['grade_moderated_note'] = '* Grade moderated and adjusted by instructor';
$string['overall_feedback_title'] = 'Overall Assessment Feedback';
$string['full_transcript_title'] = 'Full Dialogue Transcript';
$string['cancel'] = 'Cancel';
$string['submit_btn_confirm'] = 'Submit';

// Pro Edition Upgrade Notice (Admin Settings Only).
$string['pro_upgrade_heading'] = 'Explore AI Assessment Pro / Enterprise';
$string['pro_upgrade_desc'] = '<div class="card border-primary-subtle bg-light mt-2 mb-3"><div class="card-body"><h5 class="card-title text-primary mb-2">Upgrade to AI Assessment Pro</h5><p class="card-text mb-2">Unlock advanced institutional assessment capabilities with a seamless in-place upgrade that preserves all existing activities, attempts, and grades:</p><ul class="mb-3"><li><strong>Voice Oral Exams:</strong> Student Speech-to-Text (STT) &amp; Examiner Text-to-Speech (TTS) narration</li><li><strong>Real-Time Token Streaming:</strong> Word-by-word Server-Sent Events (SSE) dialogue delivery</li><li><strong>Academic Integrity Shield:</strong> Tab-switch &amp; clipboard paste telemetry with automated flagging</li><li><strong>OSCE Clinical Patient Simulation:</strong> Dedicated standardized patient roleplay mode</li><li><strong>Persona Presets &amp; Course Templates:</strong> Built-in pedagogical templates &amp; department library</li><li><strong>Cohort Analytics &amp; Competency Mapping:</strong> Criteria mastery dashboards &amp; Moodle competency auto-rating</li><li><strong>Timed Exam Windows &amp; CSV Export:</strong> Scheduled auto-close tasks, attempt management &amp; CSV reports</li></ul><a href="https://smartlearn.education" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">Learn More About Pro Edition</a></div></div>';
