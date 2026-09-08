# AI Assessment Activity Module (`mod_ai_assessment`)

An interactive, AI-powered conversational assessment activity for Moodle 4.5 – 5.2+.

Instead of fixed questions and static multiple-choice answers, **AI Assessment** engages students in an active oral examination (*viva voce*), Socratic dialogue, or scenario-based interview. Upon dialogue completion, an automated evaluation engine scores the student's verbatim responses against teacher-defined rubrics and synchronizes the grade directly into the Moodle Gradebook.

---

## Key Features

1. **Interactive AI Oral Examination**:
   - Students engage in real-time, multi-turn dialogue with an AI examiner.
   - Dual-Phase AI architecture: The conversational examiner asks probing questions without revealing solutions; a dedicated evaluator assesses the complete transcript against the rubric upon submission.
   - Anti-jailbreak protection prevents students from bypassing the assessment via prompt injection.

2. **Unified Multi-Provider AI Architecture**:
   - **Moodle Core AI Subsystem (`core_ai`)**: Native Moodle 4.5+ integration.
   - **AI Hub (`local_aihub`)**: Connects directly to centralized local AI Hub if installed.
   - **n8n Webhook / Automation**: Sends structured webhook payloads to external n8n workflows with token authentication and timeout management.
   - Automatic fallback handling ensures assessments run reliably.

3. **Flexible Dialogue Triggers**:
   - **Fixed Turns**: Automatically concludes after a set number of student turns (e.g. exactly 5 responses).
   - **Student-Triggered**: Student can submit when ready once a minimum turns threshold is satisfied.
   - **AI-Driven (Adaptive)**: The AI examiner dynamically concludes the interview when it has gathered sufficient evidence of student mastery.

4. **Document Grounding (PDF & DOCX)**:
   - Teachers can attach reference reading, case studies, or prompt sheets (PDF or Word DOCX).
   - Built-in text extraction injects document content directly into the examiner context.

5. **Gradebook Integration & Teacher Moderation**:
   - Immediate push to Moodle Gradebook (`grade_item`) upon evaluation completion.
   - Teacher Review Dashboard: Teachers can inspect full transcripts, view the rubric criteria scoring breakdown, and manually override grades and feedback.
   - Downloadable/Printable assessment reports (PDF ready).

6. **Moodle Standards & Compliance**:
   - Full GDPR Privacy API implementation (`\core_privacy`).
   - Moodle 2 Backup and Restore handlers.
   - Clean, modern Bootstrap 5 UI.

---

## Directory Structure

```
mod_ai_assessment/
├── amd/
│   ├── build/chat.min.js
│   └── src/chat.js
├── backup/
│   └── moodle2/
│       ├── backup_ai_assessment_activity_task.class.php
│       ├── backup_ai_assessment_stepslib.php
│       ├── restore_ai_assessment_activity_task.class.php
│       └── restore_ai_assessment_stepslib.php
├── classes/
│   ├── ai/
│   │   └── provider.php
│   ├── external/
│   │   ├── get_attempt_data.php
│   │   ├── override_grade.php
│   │   ├── send_message.php
│   │   └── submit_attempt.php
│   ├── extractor/
│   │   └── document_extractor.php
│   ├── privacy/
│   │   └── provider.php
│   └── assessment_manager.php
├── db/
│   ├── access.php
│   ├── install.xml
│   └── services.php
├── lang/
│   └── en/
│       └── ai_assessment.php
├── pix/
│   └── icon.svg
├── export.php
├── lib.php
├── mod_form.php
├── report.php
├── settings.php
├── styles.css
├── version.php
└── view.php
```

---

## License

GNU General Public License v3 or later.
Copyright 2025 Mohammad Nabil <mohammad@smartlearn.education>
