# AI Assessment (`mod_aiassessment`) — Free Community Edition

[![Moodle](https://img.shields.io/badge/Moodle-5.0+-orange.svg)](https://moodle.org)
[![PHP](https://img.shields.io/badge/PHP-8.1%20%7C%208.2%20%7C%208.3%20%7C%208.4-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-GPL%20v3-green.svg)](https://www.gnu.org/licenses/gpl-3.0.html)
[![Maturity](https://img.shields.io/badge/Maturity-Stable-brightgreen.svg)](https://moodle.org/plugins/)

**AI Assessment** is an open-source Moodle 5.0+ activity module that transforms conventional static testing into an **interactive, AI-powered conversational examination** (*viva voce*), Socratic dialogue, or scenario-based interview.

Instead of rigid multiple-choice questions, students engage in multi-turn dialogues with an AI examiner. Upon dialogue completion, an automated evaluation engine scores the student's verbatim responses against teacher-defined rubrics and synchronizes the grade (Points or Moodle Scales) directly into the Moodle Gradebook.

---

## Key Features (Free Community Edition)

### 1. Interactive AI Oral Examination (*Viva Voce*)
* Students converse in real-time, multi-turn dialogues with an AI examiner.
* **Dual-Phase AI Architecture**: The conversational examiner asks probing questions without revealing solutions; a dedicated evaluator assesses the complete transcript against the rubric upon submission.
* **Anti-Jailbreak Protection**: Student utterances are isolated in `<student_utterance>` delimiters to prevent prompt injection.

### 2. Unified Multi-Provider AI Engine
* **Moodle Core AI Subsystem (`core_ai`)**: Native Moodle 4.5+/5.0+ AI subsystem support.
* **Institutional AI Hub (`local_aihub`)**: Direct connection to centralized campus AI gateways.
* **n8n / Webhook Automation**: Secure webhook payloads with Bearer/API token authentication.

### 3. Flexible Dialogue & Turn Controls
* **Fixed Turns**: Automatically concludes after a set number of student turns (e.g., exactly 5 responses).
* **Student-Triggered**: Allows students to submit when ready once a minimum turns threshold is reached.
* **AI-Driven (Adaptive)**: The AI examiner dynamically concludes the interview when sufficient evidence of student understanding is gathered.

### 4. Document Grounding (PDF, DOCX, TXT)
* Teachers can attach reference reading, case studies, or prompt sheets (`.pdf`, `.docx`, or `.txt`).
* Built-in text extraction with Moodle Universal Cache (`db/caches.php`) injects document content directly into the examiner context.

### 5. Gradebook Synchronization & Teacher Moderation
* Immediate push to Moodle Gradebook (`grade_item`) supporting both **Point** and **Scale** grading.
* **Teacher Review Dashboard (`report.php`)**: Instructors can inspect full transcripts, view the rubric criteria scoring breakdown, and manually override grades and feedback.
* **Print-Ready & RTL-Ready Reports (`export.php`)**: Clean Bootstrap 5 UI with full RTL support.
* **New Moodle 5.0+ Icon**: Features the **Glassmorphic Rubric & AI Star** icon (`pix/icon.svg` & `pix/monologo.svg` for Activity Chooser purpose styling).

### 6. Enterprise Privacy & Compliance
* Full **GDPR Privacy API** implementation (`\core_privacy`).
* Native **Moodle 2 Backup & Restore**, **Group Mode**, and **Course Reset** support.

---

## Free vs. Pro Edition Comparison

| Feature | Free Community Edition | Pro / Enterprise Edition |
| :--- | :---: | :---: |
| **Interactive AI Viva Voce Chat** | ✅ Included | ✅ Included |
| **Multi-Provider AI (Core AI, AI Hub, n8n)** | ✅ Included | ✅ Included |
| **Document Grounding (PDF / DOCX / TXT)** | ✅ Included | ✅ Included |
| **Automated Rubric Evaluation & Scale Grading** | ✅ Included | ✅ Included |
| **Gradebook Sync, Group Mode & Course Reset** | ✅ Included | ✅ Included |
| **GDPR Privacy & Backup/Restore APIs** | ✅ Included | ✅ Included |
| **Speech-to-Text (STT) Student Voice Input** | ❌ | ✅ Included |
| **Text-to-Speech (TTS) Examiner Voice Narration** | ❌ | ✅ Included |
| **Real-time SSE Word-by-Word Streaming** | ❌ | ✅ Included |
| **Academic Integrity Shield (Tab-switch & Paste audit)** | ❌ | ✅ Included |
| **Persona Presets & Course Template Library** | ❌ | ✅ Included |
| **OSCE Healthcare Patient Simulation Mode** | ❌ | ✅ Included |
| **Cohort Analytics, CSV Export & Competency Mapping** | ❌ | ✅ Included |

Upgrade seamlessly in place (preserving all existing activities, attempts, and grades) at [SmartLearn Education](https://smartlearn.education).

---

## System Requirements

* **Moodle**: 5.0+ (Build `2025041400` or higher)
* **PHP**: 8.1, 8.2, 8.3, or 8.4
* **Database**: MySQL 8.0+, MariaDB 10.6+, or PostgreSQL 13+

---

## Installation

### Option A: Via Moodle Plugins Directory (Recommended)
1. Log in to your Moodle site as an administrator.
2. Navigate to **Site administration > Plugins > Install plugins**.
3. Search for **AI Assessment** and click **Install**.

### Option B: Manual Installation via Git
Clone this repository into your Moodle `mod/aiassessment` directory:
```bash
cd /path/to/moodle/mod
git clone https://github.com/Smartlearn-edu/moodle-mod_aiassessment.git aiassessment
```
Visit **Site administration > Notifications** to complete the database installation.

---

## Administrator Guide (Site Administration Settings)

Navigate to **Site administration > Plugins > Activity modules > AI Assessment**.

### 1. AI Provider Configuration
| Setting | Key | Default | Description |
| :--- | :--- | :--- | :--- |
| **AI Provider** | `provider` | `default` | Selects the site-wide AI backend: `Default (Core AI / Auto)`, `Moodle Core AI (core_ai)`, `AI Hub (local_aihub)`, or `n8n Webhook`. |
| **Core AI Fallback** | `coreai_fallback` | `Enabled (1)` | When enabled, automatically falls back to Moodle Core AI if the primary configured provider fails or is unavailable. |

### 2. n8n Webhook Settings
| Setting | Key | Default | Description |
| :--- | :--- | :--- | :--- |
| **n8n Webhook URL** | `n8n_webhook_url` | *(empty)* | Full HTTPS endpoint URL for your n8n workflow or custom LLM webhook. |
| **n8n Auth Token** | `n8n_auth_token` | *(empty)* | Secret bearer/API token sent in the request header to authenticate webhook calls (masked in UI). |
| **n8n Header Name** | `n8n_header_name` | `Authorization` | HTTP header name used to transmit the auth token (e.g., `Authorization` or `X-API-Key`). |
| **n8n Timeout (seconds)** | `n8n_timeout` | `45` | Maximum HTTP request timeout in seconds when waiting for webhook responses. |

### 3. Activity Defaults
| Setting | Key | Default | Description |
| :--- | :--- | :--- | :--- |
| **Default Ending Mode** | `default_ending_mode` | `student_submit` | Pre-selected ending rule for new activities: `Student submit`, `Fixed turns`, or `AI-driven`. |
| **Default Min Turns** | `default_min_turns` | `3` | Default minimum number of student turns required before submission (for `Student submit` and `AI-driven` modes). |
| **Default Max Turns** | `default_max_turns` | `8` | Default maximum number of student turns before the interview automatically concludes. |

---

## Teacher Guide: Creating & Configuring an Activity

1. Turn **Edit mode** on in your Moodle course.
2. Click **Add an activity or resource** and select **AI Assessment**.
3. Configure each section below and click **Save and display**:

### 1. General
* **Name** *(Required, max 255 chars)*: Title of the assessment shown on the course page.
* **Description** & **Display description on course page**: Instructions or overview shown to students before they start.

### 2. Assessment Prompt & AI Persona
* **Assessment Prompt / Topic** *(Required, `prompt`)*: The core topic, learning objectives, or scenario instructions guiding what the AI asks the student.
* **Examiner Persona** (`examiner_persona`): Defines the AI's tone, strictness, and questioning style (e.g., encouraging tutor vs. rigorous examiner).
* **Grading Rubric** *(Required, `rubric`)*: Criteria and expectations used by the evaluator AI to score the transcript.
* **Opening Message Mode** (`opening_mode`):
  * `AI-generated`: The AI generates a contextual opening question automatically.
  * `Custom opening message`: You write the exact first message/question.
* **Custom Opening Message** (`custom_opening`, *shown only when Custom is selected*): Exact greeting/first question displayed when a student starts an attempt.

### 3. Dialogue Flow & Ending Rules
* **Ending Mode** (`ending_mode`):
  * `Student submit`: Student can click **Submit for Grading** once `Minimum turns` is reached.
  * `Fixed turns`: Conversation ends automatically after `Maximum turns` student responses.
  * `AI-driven`: AI concludes the interview once it has enough evidence (between `Minimum turns` and `Maximum turns`).
* **Minimum Turns** (`min_turns`, *hidden in Fixed turns mode*): Minimum student responses required before the assessment can end.
* **Maximum Turns** (`max_turns`): Hard cap on student responses; the assessment automatically submits when reached.

### 4. Reference Material & Documents
* **Reference File** (`reference_files`): Upload 1 reference document (`.pdf`, `.docx`, or `.txt`) such as a case study, reading, or lab sheet.
* **Inject Document Context into AI** (`enable_doc_context`, *default: checked*): Extracts and caches the document text so the AI examiner and evaluator ground questions and grading in your material.

### 5. Attempts & Grading Method
* **Attempts Allowed** (`maxattempts`, *default: 1*): Choose `Unlimited`, `1`, `2`, `3`, `5`, or `10`.
* **Grading Method** (`gradingmethod`, *hidden when Attempts Allowed = 1*): How multiple attempts are aggregated in the Gradebook: `Highest grade`, `Latest attempt`, or `Average grade`.

### 6. Standard Moodle Settings
* **Grade**: Choose Point or Scale grading, maximum grade, grade to pass, and Gradebook category.
* **Common module settings**: Visibility, ID number, Group mode (`No groups`, `Separate groups`, `Visible groups`), and Grouping.
* **Restrict access**, **Activity completion**, **Tags**, and **Competencies**.

---

## License

Licensed under the [GNU General Public License, Version 3](https://www.gnu.org/licenses/gpl-3.0.html).  
Copyright 2025–2026 Mohammad Nabil <mohammad@smartlearn.education> | SmartLearn Education
