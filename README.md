# AI Assessment (`mod_aiassessment`) — Free Community Edition

[![Moodle](https://img.shields.io/badge/Moodle-5.0+-orange.svg)](https://moodle.org)
[![PHP](https://img.shields.io/badge/PHP-8.1%20%7C%208.2%20%7C%208.3%20%7C%208.4-blue.svg)](https://php.net)
[![License](https://img.shields.io/badge/License-GPL%20v3-green.svg)](https://www.gnu.org/licenses/gpl-3.0.html)
[![Maturity](https://img.shields.io/badge/Maturity-Stable-brightgreen.svg)](https://moodle.org/plugins/)

**AI Assessment** is an open-source Moodle activity module that transforms conventional static testing into an **interactive, AI-powered conversational examination** (*viva voce*), Socratic dialogue, or scenario-based interview.

Instead of rigid multiple-choice questions, students engage in multi-turn dialogues with an AI examiner. Upon dialogue completion, an automated evaluation engine scores the student's verbatim responses against teacher-defined rubrics and synchronizes the grade directly into the Moodle Gradebook.

---

## 🌟 Key Features (Free Community Edition)

### 1. 🎓 Interactive AI Oral Examination (*Viva Voce*)
- Students converse in real-time, multi-turn dialogues with an AI examiner.
- **Dual-Phase AI Architecture**: The conversational examiner asks probing questions without revealing solutions; a dedicated evaluator assesses the complete transcript against the rubric upon submission.
- Anti-jailbreak protection prevents students from bypassing the assessment via prompt injection.

### 2. 🔌 Unified Multi-Provider AI Engine
- **Moodle Core AI Subsystem (`core_ai`)**: Native Moodle 4.5+ AI subsystem support.
- **Institutional AI Hub (`local_aihub`)**: Direct connection to centralized campus AI gateways.
- **n8n / Webhook Automation**: Secure webhook payloads with Bearer token authentication.

### 3. 🎯 Flexible Dialogue & Turn Controls
- **Fixed Turns**: Automatically concludes after a set number of student turns (e.g., exactly 5 responses).
- **Student-Triggered**: Allows students to submit when ready once a minimum turns threshold is reached.
- **AI-Driven (Adaptive)**: The AI examiner dynamically concludes the interview when sufficient evidence of student understanding is gathered.

### 4. 📄 Document Grounding (PDF & DOCX)
- Teachers can attach reference reading, case studies, or prompt sheets (PDF or Word DOCX).
- Built-in text extraction injects document content directly into the examiner context.

### 5. 📊 Gradebook Synchronization & Teacher Moderation
- Immediate push to Moodle Gradebook (`grade_item`) upon evaluation completion.
- **Teacher Review Dashboard**: Instructors can inspect full transcripts, view the rubric criteria scoring breakdown, and manually override grades and feedback.
- Print-ready assessment reports.

### 6. 🔒 Enterprise Privacy & Compliance
- Full **GDPR Privacy API** implementation (`\core_privacy`).
- Native **Moodle 2 Backup & Restore** support.
- Clean Bootstrap 5 responsive UI.

---

## 💎 Free vs. Pro Edition Comparison

| Feature | Free Community Edition | Pro / Enterprise Edition |
| :--- | :---: | :---: |
| **Interactive AI Viva Voce Chat** | ✅ Included | ✅ Included |
| **Multi-Provider AI (Core AI, AI Hub, n8n)** | ✅ Included | ✅ Included |
| **Document Grounding (PDF / DOCX)** | ✅ Included | ✅ Included |
| **Automated Rubric Evaluation** | ✅ Included | ✅ Included |
| **Gradebook Sync & Teacher Overrides** | ✅ Included | ✅ Included |
| **GDPR Privacy & Backup/Restore APIs** | ✅ Included | ✅ Included |
| **Speech-to-Text (STT) Student Voice Input** | ❌ | ✅ Included |
| **Text-to-Speech (TTS) Examiner Voice Narration** | ❌ | ✅ Included |
| **Real-time SSE Word-by-Word Streaming** | ❌ | ✅ Included |
| **Academic Integrity Shield (Tab-switch & Paste audit)** | ❌ | ✅ Included |
| **Persona Presets & Course Template Library** | ❌ | ✅ Included |
| **OSCE Healthcare Patient Simulation Mode** | ❌ | ✅ Included |
| **Cohort Analytics & Competency Mapping** | ❌ | ✅ Included |

Upgrade seamlessly in place (preserving all existing activities, attempts, and grades) at [SmartLearn Education](https://smartlearn.education).

---

## 📋 System Requirements

- **Moodle**: 5.0+ (Build `2025041400` or higher)
- **PHP**: 8.1, 8.2, 8.3, or 8.4
- **Database**: MySQL 8.0+, MariaDB 10.6+, or PostgreSQL 13+

---

## 🚀 Installation

### Option A: Via Moodle Plugins Directory (Recommended)
1. Log in to your Moodle site as an administrator.
2. Navigate to **Site Administration > Plugins > Install plugins**.
3. Search for **AI Assessment** and click **Install**.

### Option B: Manual Installation via Git
Clone this repository into your Moodle `mod/aiassessment` directory:
```bash
cd /path/to/moodle/mod
git clone https://github.com/Smartlearn-edu/moodle-mod_aiassessment.git aiassessment
```

Visit **Site Administration > Notifications** to complete the database installation.

---

## ⚙️ Configuration

1. Go to **Site Administration > Plugins > Activity modules > AI Assessment**.
2. Select your default AI Provider:
   - **Moodle Core AI (`core_ai`)**: Uses Moodle's built-in AI providers configured in *Site Administration > AI*.
   - **AI Hub (`local_aihub`)**: Integrates with the SmartLearn AI Hub plugin.
   - **n8n / Webhook**: Enter your webhook endpoint URL and bearer token.
3. Save changes.

---

## 📄 License

Licensed under the [GNU General Public License, Version 3](https://www.gnu.org/licenses/gpl-3.0.html).  
Copyright 2025–2026 Mohammad Nabil <mohammad@smartlearn.education> | SmartLearn Education
