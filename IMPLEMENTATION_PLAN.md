# Implementation Plan: mod_aiassessment v2.0 — 16 Features

## Overview

All 16 features organized into 4 phases. Each feature specifies exactly which files change, what database columns are added, and the technical approach.

**Current version**: `2026090802` (v1.0.1)
**Target version**: `2026091000` (v2.0.0)

---

## Database Schema Changes (All Phases)

All schema changes are applied via `db/upgrade.php` with a single version bump. Here is the complete picture:

### Table: `aiassessment` — New Columns

| Column | Type | Default | Feature | Purpose |
|---|---|---|---|---|
| `timeopen` | int(10) | 0 | #2 | Assessment opens at this timestamp |
| `timeclose` | int(10) | 0 | #2 | Assessment closes at this timestamp |
| `timelimit` | int(10) | 0 | #2 | Max seconds per attempt (0 = unlimited) |
| `assessment_mode` | char(20) | 'standard' | #16 | `standard` or `osce_patient` |
| `patient_case` | text | null | #16 | Patient case sheet (OSCE mode only) |
| `preset_key` | char(50) | null | #7 | Which built-in preset was used (tracking only) |
| `voice_input_enabled` | int(2) | 0 | #10 | Enable microphone input for students |
| `voice_output_enabled` | int(2) | 0 | #11 | Enable TTS for AI examiner responses |

### Table: `aiassessment_attempts` — New Columns

| Column | Type | Default | Feature | Purpose |
|---|---|---|---|---|
| `integrity_tab_switches` | int(6) | 0 | #4 | Count of window blur events |
| `integrity_paste_count` | int(6) | 0 | #5 | Count of paste events |
| `integrity_paste_chars` | int(10) | 0 | #5 | Total characters pasted |
| `integrity_status` | char(20) | 'clean' | #6 | `clean`, `review`, or `flagged` |
| `attempt_summary` | text | null | #9 | AI-generated 3-line summary |
| `timestarted` | int(10) | 0 | #2 | When student actually started |

### New Table: `aiassessment_presets`

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) | Auto-increment PK |
| `courseid` | int(10) | FK → course.id (0 = site-wide) |
| `userid` | int(10) | FK → user.id (who created it) |
| `name` | char(255) | Preset display name |
| `prompt` | text | Assessment topic |
| `examiner_persona` | text | Persona instructions |
| `rubric` | text | Rubric criteria |
| `assessment_mode` | char(20) | `standard` or `osce_patient` |
| `patient_case` | text | OSCE case (if applicable) |
| `timecreated` | int(10) | |
| `timemodified` | int(10) | |

### New Table: `aiassessment_competency_map`

| Column | Type | Notes |
|---|---|---|
| `id` | int(10) | Auto-increment PK |
| `assessmentid` | int(10) | FK → aiassessment.id |
| `criterion_name` | char(255) | Name matching rubric criterion |
| `competencyid` | int(10) | FK → competency.id |

---

## Phase 1: Foundation & Trust

> **Goal**: Make the plugin trustworthy enough for institutional procurement.

---

### Feature 1: Evidence-Backed Grading

**Files modified:**

#### [MODIFY] [assessment_manager.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/classes/assessment_manager.php)

Update the evaluation prompt (lines 304–315) to require `evidence_quotes` in the JSON schema:

```
Current:
  {"name": "<Criterion name>", "score": <0-100>, "feedback": "<Specific feedback>"}

New:
  {"name": "<Criterion name>", "score": <0-100>, "feedback": "<Specific feedback>",
   "evidence_quotes": ["<Exact student quote 1>", "<Exact student quote 2>"]}
```

Add instruction to the system prompt: *"For every criterion, you MUST cite 1-3 verbatim quotes from the student's responses as direct evidence supporting the assigned score. Copy the student's exact words."*

No DB schema change — the `evidence_quotes` array is stored within the existing `rubric_breakdown` JSON column.

#### [MODIFY] [report.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/report.php)

In the single-attempt review section (lines 122–131), render `evidence_quotes` under each criterion card:

```html
<div class="mt-2 ps-3 border-start border-primary border-3">
  <small class="text-muted fst-italic">"exact student quote..."</small>
</div>
```

#### [MODIFY] [results_view.mustache](file:///home/mohammad/Dev/plugins/mod/aiassessment/templates/results_view.mustache)

Add `evidence_quotes` rendering inside the `{{#criteria}}` loop (lines 75–83):

```mustache
{{#evidence_quotes}}
  <div class="mt-1 ps-3 border-start border-primary border-2">
    <small class="text-muted fst-italic">"{{.}}"</small>
  </div>
{{/evidence_quotes}}
```

#### [MODIFY] [export.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/export.php)

Add evidence quotes rendering in the PDF/print export under each criterion block (after line 112).

---

### Feature 2: Assessment Time Windows

**Files modified:**

#### [MODIFY] [install.xml](file:///home/mohammad/Dev/plugins/mod/aiassessment/db/install.xml)

Add `timeopen`, `timeclose`, `timelimit` fields to `aiassessment` table.
Add `timestarted` field to `aiassessment_attempts` table.

#### [NEW] `db/upgrade.php`

Add the new columns via `$dbman->add_field()` calls for the upgrade path.

#### [MODIFY] [mod_form.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/mod_form.php)

Add new section **"Availability & Time Limits"** between "Dialogue Flow" and "Reference Material":

```php
$mform->addElement('header', 'availability_settings', get_string('availability_settings', 'mod_aiassessment'));
$mform->addElement('date_time_selector', 'timeopen', get_string('timeopen', 'mod_aiassessment'), ['optional' => true]);
$mform->addElement('date_time_selector', 'timeclose', get_string('timeclose', 'mod_aiassessment'), ['optional' => true]);
$mform->addElement('duration', 'timelimit', get_string('timelimit', 'mod_aiassessment'), ['optional' => true]);
```

#### [MODIFY] [view.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/view.php)

Before creating/resuming an attempt, add availability checks:

```php
$now = time();
if (!empty($assessment->timeopen) && $now < $assessment->timeopen) {
    // Show "Assessment opens on..." message. Block access.
}
if (!empty($assessment->timeclose) && $now > $assessment->timeclose) {
    // Show "Assessment closed on..." message. Block access.
}
```

When rendering the chat view, pass `timelimit` and `timestarted` to the JS module. When the attempt is created in `assessment_manager::get_or_create_attempt()`, set `timestarted = time()`.

#### [MODIFY] [chat.js](file:///home/mohammad/Dev/plugins/mod/aiassessment/amd/src/chat.js)

If `timelimit > 0`, render a countdown timer in the chat header. When timer reaches zero, auto-submit the assessment.

#### [MODIFY] [lib.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/lib.php)

Update `aiassessment_add_instance()` and `aiassessment_update_instance()` to save the new fields.

#### [MODIFY] [lang/en/aiassessment.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/lang/en/aiassessment.php)

Add strings: `availability_settings`, `timeopen`, `timeopen_help`, `timeclose`, `timeclose_help`, `timelimit`, `timelimit_help`, `error_not_open_yet`, `error_already_closed`, `error_time_expired`.

---

### Features 4, 5, 6: Academic Integrity Shield

**Files modified/created:**

#### [NEW] `classes/integrity_manager.php`

Static helper class:

```php
class integrity_manager {
    /**
     * Computes the integrity status from raw metrics.
     * @return string 'clean'|'review'|'flagged'
     */
    public static function compute_status(int $tabswitches, int $pastecount, int $pastechars): string {
        if ($tabswitches >= 5 || $pastechars >= 200) return 'flagged';
        if ($tabswitches >= 2 || $pastecount >= 1) return 'review';
        return 'clean';
    }
}
```

#### [NEW] `classes/external/update_integrity.php`

New AJAX web service that the JS module calls periodically to sync integrity counters:

- Parameters: `cmid`, `attemptid`, `tab_switches`, `paste_count`, `paste_chars`
- Validates ownership, updates the attempt record, computes `integrity_status`

#### [MODIFY] [services.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/db/services.php)

Register `mod_aiassessment_update_integrity` web service.

#### [NEW] `amd/src/integrity.js`

AMD module loaded alongside `chat.js` on the chat view page:

```javascript
// Tab-switch tracking
var tabSwitchCount = 0;
$(window).on('blur', function() {
    tabSwitchCount++;
    syncIntegrity();
});

// Paste interception
$('#ai-chat-input').on('paste', function(e) {
    var pasted = (e.originalEvent || e).clipboardData.getData('text/plain');
    pasteCount++;
    pasteChars += pasted.length;
    if (pasted.length > 80) {
        // Option: block paste or allow but flag
    }
    syncIntegrity();
});
```

Calls `mod_aiassessment_update_integrity` via Moodle AJAX.

#### [MODIFY] [view.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/view.php)

Load the integrity AMD module alongside chat:

```php
$PAGE->requires->js_call_amd('mod_aiassessment/integrity', 'init', [[
    'cmid' => $cm->id,
    'attemptid' => $activeattempt->id,
]]);
```

#### [MODIFY] [report.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/report.php)

Add "Integrity" column to the attempts table (after line 201):

```php
echo '<th class="text-center">Integrity</th>';
```

Render colored badges based on `integrity_status`:
- `clean` → 🟢 `<span class="badge bg-success">Clean</span>`
- `review` → 🟡 `<span class="badge bg-warning text-dark">Review</span>`
- `flagged` → 🔴 `<span class="badge bg-danger">Flagged</span>`

In the single-attempt review, show detailed counters: "Tab switches: 7 | Pastes: 3 (482 chars)".

---

### Feature 13: Rich Moodle Events

**Files created:**

#### [NEW] `classes/event/attempt_started.php`

```php
class attempt_started extends \core\event\base {
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = 'aiassessment_attempts';
    }
}
```

#### [NEW] `classes/event/attempt_graded.php`

Same pattern, `crud = 'u'`. Includes `other => ['grade' => $finalgrade]`.

#### [NEW] `classes/event/integrity_flagged.php`

Fired when `integrity_manager::compute_status()` returns `flagged`. `crud = 'u'`, `edulevel = LEVEL_PARTICIPATING`.

#### [NEW] `classes/event/teacher_override_applied.php`

Fired in `report.php` when a teacher saves a grade override. `crud = 'u'`, `edulevel = LEVEL_TEACHING`.

**Files modified:**

#### [MODIFY] [assessment_manager.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/classes/assessment_manager.php)

- In `get_or_create_attempt()`: Fire `attempt_started` after creating a new attempt.
- In `evaluate_and_grade_attempt()`: Fire `attempt_graded` after writing to gradebook.

#### [MODIFY] [report.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/report.php)

In the grade override handler (line 45–62): Fire `teacher_override_applied`.

#### [MODIFY] `classes/external/update_integrity.php`

When status transitions to `flagged`: Fire `integrity_flagged`.

#### [MODIFY] [lang/en/aiassessment.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/lang/en/aiassessment.php)

Add event description strings: `event_attempt_started`, `event_attempt_graded`, `event_integrity_flagged`, `event_teacher_override`.

---

## Phase 2: Teacher UX & Analytics

> **Goal**: Reduce setup friction and give teachers class-wide insight.

---

### Feature 7: Persona Presets

**Files created:**

#### [NEW] `classes/preset_manager.php`

```php
class preset_manager {
    /** Built-in presets stored as PHP arrays (not DB). */
    const BUILTIN_PRESETS = [
        'thesis_defense' => [...],
        'socratic_mastery' => [...],
        'cefr_language' => [...],
        'job_interview' => [...],
        'osce_patient' => [...],
    ];

    public static function get_builtin_presets(): array { ... }
    public static function get_user_presets(int $courseid): array { ... }
}
```

Each preset contains: `name`, `prompt`, `examiner_persona`, `rubric`, `assessment_mode`, `patient_case`.

**Files modified:**

#### [MODIFY] [mod_form.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/mod_form.php)

Add a `select` element **before** the prompt textarea:

```php
$presetoptions = ['none' => 'Start from scratch'] + preset_manager::get_builtin_preset_names();
$mform->addElement('select', 'preset_key', get_string('preset', 'mod_aiassessment'), $presetoptions);
$mform->addHelpButton('preset_key', 'preset', 'mod_aiassessment');
```

#### [NEW] `amd/src/presets.js`

Listens to the preset dropdown change. When a preset is selected, fetches the preset data and fills the form fields (prompt, examiner_persona, rubric). Uses `core/ajax` to call a new web service or embeds preset data as a JSON data attribute on the form.

---

### Feature 8: Saveable Custom Templates

**Files modified/created:**

#### [MODIFY] [install.xml](file:///home/mohammad/Dev/plugins/mod/aiassessment/db/install.xml)

Add the `aiassessment_presets` table defined above.

#### [NEW] `classes/external/save_preset.php`

Web service that saves the current form configuration as a reusable preset:
- Parameters: `courseid`, `name`, `prompt`, `examiner_persona`, `rubric`, `assessment_mode`, `patient_case`
- Validates `mod/aiassessment:addinstance` capability
- Inserts into `aiassessment_presets`

#### [NEW] `classes/external/get_presets.php`

Web service that returns built-in + user-saved presets for a given course.

#### [MODIFY] [services.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/db/services.php)

Register `mod_aiassessment_save_preset` and `mod_aiassessment_get_presets`.

#### [MODIFY] [mod_form.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/mod_form.php)

Add a "Save as Template" button below the rubric field that triggers the save preset AJAX call.

---

### Feature 9: Transcript Summary View

**Files modified:**

#### [MODIFY] [assessment_manager.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/classes/assessment_manager.php)

After grading in `evaluate_and_grade_attempt()`, make one additional AI call to generate a 3-line summary:

```php
$summaryprompt = "Summarize this student's assessment performance in exactly 3 concise sentences...";
$summaryresult = provider::generate_text($summaryprompt, $transcript, $contextid, $attempt->userid, 'Attempt Summary');
if (!empty($summaryresult['success'])) {
    $attempt->attempt_summary = $summaryresult['response'];
}
```

#### [MODIFY] [report.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/report.php)

In the attempts table, show the `attempt_summary` as a tooltip or expandable row below each attempt entry. Makes it possible to scan 40 attempts without clicking into each one.

---

### Feature 3: Cohort Analytics Dashboard

**Files created:**

#### [NEW] `classes/analytics_manager.php`

```php
class analytics_manager {
    /**
     * Returns per-criterion averages across all graded attempts.
     * @return array [['name' => 'Critical Thinking', 'avg_score' => 72.3, 'count' => 45], ...]
     */
    public static function get_criteria_averages(int $assessmentid): array { ... }

    /**
     * Returns per-student criterion scores for heatmap display.
     * @return array [['userid' => 123, 'fullname' => '...', 'criteria' => [...]], ...]
     */
    public static function get_student_criterion_matrix(int $assessmentid): array { ... }
}
```

Implementation: Queries all graded attempts, decodes each `rubric_breakdown` JSON, aggregates scores by criterion name.

#### [NEW] `templates/cohort_analytics.mustache`

Renders:
- Bar chart using Moodle's core `core/chart_bar` and `core/chart_output_chartjs` (already in Moodle core, no external deps)
- Student × criterion score table with color-coded cells (≥70 green, 50–69 amber, <50 red)
- AI-generated class-wide summary paragraph

**Files modified:**

#### [MODIFY] [report.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/report.php)

Add a sub-tab or toggle: **"All Attempts"** | **"Cohort Analytics"**

When "Cohort Analytics" is selected, call `analytics_manager::get_criteria_averages()` and render via the new template.

---

## Phase 3: Student Experience

> **Goal**: Transform the text chat into a true oral examination experience.

---

### Feature 10: Voice Input (Speech-to-Text)

**Files created:**

#### [NEW] `amd/src/voice.js`

AMD module that manages both STT and TTS:

```javascript
var Voice = {
    recognition: null,
    isListening: false,

    initSTT: function() {
        var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            // Hide the mic button — browser doesn't support it
            return;
        }
        this.recognition = new SpeechRecognition();
        this.recognition.continuous = true;
        this.recognition.interimResults = true;
        this.recognition.lang = this.lang || 'en-US'; // Feature #14
        this.recognition.onresult = function(event) {
            // Append transcript to #ai-chat-input
        };
    },

    toggleListening: function() {
        if (this.isListening) {
            this.recognition.stop();
        } else {
            this.recognition.start();
        }
        this.isListening = !this.isListening;
    }
};
```

**Files modified:**

#### [MODIFY] [chat_view.mustache](file:///home/mohammad/Dev/plugins/mod/aiassessment/templates/chat_view.mustache)

Add a microphone button next to the send button in the input footer (after line 102):

```mustache
{{#voice_input_enabled}}
<button id="ai-chat-mic-btn" class="btn btn-outline-secondary rounded-circle ms-1"
        style="width: 44px; height: 44px;" title="Speak your answer">
    <i class="fa fa-microphone"></i>
</button>
{{/voice_input_enabled}}
```

#### [MODIFY] [view.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/view.php)

Pass `voice_input_enabled` to the template data. Load the voice AMD module:

```php
if (!empty($assessment->voice_input_enabled)) {
    $PAGE->requires->js_call_amd('mod_aiassessment/voice', 'initSTT', [[
        'lang' => current_language(),
    ]]);
}
```

#### [MODIFY] [mod_form.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/mod_form.php)

Add checkbox in a new "Voice & Audio" section:

```php
$mform->addElement('header', 'voice_settings', get_string('voice_settings', 'mod_aiassessment'));
$mform->addElement('advcheckbox', 'voice_input_enabled', get_string('voice_input_enabled', 'mod_aiassessment'));
$mform->addElement('advcheckbox', 'voice_output_enabled', get_string('voice_output_enabled', 'mod_aiassessment'));
```

---

### Feature 11: Examiner Voice Output (TTS)

**Files modified:**

#### [MODIFY] `amd/src/voice.js`

Add TTS methods to the same module:

```javascript
speakText: function(text) {
    if (!window.speechSynthesis || !this.ttsEnabled) return;
    var utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = this.lang || 'en-US';
    utterance.rate = 0.95;
    window.speechSynthesis.speak(utterance);
},

toggleTTS: function() {
    this.ttsEnabled = !this.ttsEnabled;
    // Update toggle button UI
}
```

#### [MODIFY] [chat.js](file:///home/mohammad/Dev/plugins/mod/aiassessment/amd/src/chat.js)

After receiving the AI response and appending it to the DOM, call `Voice.speakText(response.message)` if TTS is enabled.

#### [MODIFY] [chat_view.mustache](file:///home/mohammad/Dev/plugins/mod/aiassessment/templates/chat_view.mustache)

Add a speaker toggle button in the header bar:

```mustache
{{#voice_output_enabled}}
<button id="ai-chat-tts-toggle" class="btn btn-sm btn-outline-secondary rounded-pill me-2">
    <i class="fa fa-volume-up me-1"></i>Examiner Voice: On
</button>
{{/voice_output_enabled}}
```

---

### Feature 12: Token Streaming

> [!IMPORTANT]
> This is the most technically complex feature. It requires a new server-side SSE endpoint because Moodle's external API (`core_external`) is synchronous request/response only.

**Files created:**

#### [NEW] `stream.php`

A standalone PHP endpoint (not a Moodle external service) that uses Server-Sent Events:

```php
require_once(__DIR__ . '/../../config.php');
// Validate session, cmid, attemptid, capability
// Set headers for SSE:
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');

// Call the AI provider with streaming enabled
// For each chunk, output: echo "data: " . json_encode(['chunk' => $text]) . "\n\n";
// flush();
```

Requires extending `classes/ai/provider.php` to support a streaming callback mode.

#### [MODIFY] `classes/ai/provider.php`

Add a `generate_text_stream()` method that accepts a callable `$onchunk` parameter. For `core_ai` provider: check if Moodle's AI subsystem supports streaming (Moodle 5.x may). For `n8n`: use chunked cURL transfer. For `aihub`: check `local_aihub` API.

**Fallback**: If the provider doesn't support streaming, buffer the full response and emit it as a single SSE event. The student still sees faster perceived performance because the SSE connection is established immediately.

#### [MODIFY] [chat.js](file:///home/mohammad/Dev/plugins/mod/aiassessment/amd/src/chat.js)

Replace the synchronous AJAX `send_message` call with a `fetch()` to `stream.php` using the ReadableStream API:

```javascript
var response = await fetch(streamUrl, {method: 'POST', body: formData});
var reader = response.body.getReader();
var decoder = new TextDecoder();
while (true) {
    var {done, value} = await reader.read();
    if (done) break;
    var chunk = decoder.decode(value);
    // Append chunk text to the AI bubble in real-time
}
```

> [!NOTE]
> The existing `send_message` AJAX service remains as a non-streaming fallback. `chat.js` can detect SSE support and fall back to the synchronous call if needed.

---

## Phase 4: Ecosystem & Verticals

> **Goal**: Capture non-English markets, enable accreditation workflows, unlock medical/nursing vertical.

---

### Feature 14: Multi-Language AI Prompts

**Files modified:**

#### [MODIFY] [assessment_manager.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/classes/assessment_manager.php)

At the beginning of both `initialize_opening_question()` and `process_student_message()`, detect the course language:

```php
$courselang = $DB->get_field('course', 'lang', ['id' => $assessment->course]);
if (empty($courselang)) {
    $courselang = get_config('core', 'lang') ?: 'en';
}
```

Prepend a language instruction to the system prompt:

```php
$systemprompt = "IMPORTANT: Conduct this entire examination in {$languagename}. " .
    "All your questions, responses, and feedback must be in {$languagename}.\n\n" .
    $systemprompt;
```

Also prepend to the evaluation prompt so the AI writes `feedback`, `summary`, `evidence_quotes` in the course language.

#### [MODIFY] `amd/src/voice.js`

Set `this.recognition.lang` dynamically based on course language code passed from PHP.

---

### Feature 15: Competency Auto-Mapping

**Files modified/created:**

#### [MODIFY] [install.xml](file:///home/mohammad/Dev/plugins/mod/aiassessment/db/install.xml)

Add `aiassessment_competency_map` table.

#### [MODIFY] [mod_form.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/mod_form.php)

Add a new section **"Competency Mapping"** (shown only if competencies are enabled for the course):

```php
$competencies = \core_competency\api::list_course_competencies($COURSE->id);
if (!empty($competencies)) {
    $mform->addElement('header', 'competency_settings', get_string('competency_mapping', 'mod_aiassessment'));
    // For each competency, show a text field where teacher types the rubric criterion name
    // that maps to this competency. Or use a repeating group element.
}
```

#### [NEW] `classes/competency_handler.php`

```php
class competency_handler {
    /**
     * After grading, auto-rate competencies based on criterion scores.
     */
    public static function rate_competencies(\stdClass $assessment, \stdClass $attempt): void {
        global $DB;
        $mappings = $DB->get_records('aiassessment_competency_map', ['assessmentid' => $assessment->id]);
        $criteria = json_decode($attempt->rubric_breakdown, true);

        foreach ($mappings as $map) {
            // Find the matching criterion score
            foreach ($criteria as $c) {
                if ($c['name'] === $map->criterion_name) {
                    $grade = self::score_to_competency_grade($c['score']);
                    \core_competency\api::grade_competency_in_course(
                        $assessment->course, $attempt->userid, $map->competencyid, $grade
                    );
                }
            }
        }
    }

    private static function score_to_competency_grade(int $score): int {
        // Map 0-100 score to competency scale (typically 1-4)
        if ($score >= 80) return 4; // Proficient
        if ($score >= 60) return 3; // Competent
        if ($score >= 40) return 2; // Developing
        return 1; // Not yet competent
    }
}
```

#### [MODIFY] [assessment_manager.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/classes/assessment_manager.php)

After `aiassessment_update_grades()` in `evaluate_and_grade_attempt()`, call:

```php
competency_handler::rate_competencies($assessment, $attempt);
```

---

### Feature 16: OSCE Patient Mode

**Files modified:**

#### [MODIFY] [mod_form.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/mod_form.php)

Add `assessment_mode` selector in the "Assessment Prompt" section:

```php
$modeoptions = [
    'standard' => get_string('mode_standard', 'mod_aiassessment'),
    'osce_patient' => get_string('mode_osce', 'mod_aiassessment'),
];
$mform->addElement('select', 'assessment_mode', get_string('assessment_mode', 'mod_aiassessment'), $modeoptions);
```

Add `patient_case` textarea, hidden unless `assessment_mode == 'osce_patient'`:

```php
$mform->addElement('textarea', 'patient_case', get_string('patient_case', 'mod_aiassessment'), ['rows' => 8, 'cols' => 60]);
$mform->hideIf('patient_case', 'assessment_mode', 'neq', 'osce_patient');
```

#### [MODIFY] [assessment_manager.php](file:///home/mohammad/Dev/plugins/mod/aiassessment/classes/assessment_manager.php)

In `process_student_message()`, check `$assessment->assessment_mode`. If `osce_patient`, use a completely different system prompt:

```php
if ($assessment->assessment_mode === 'osce_patient') {
    $systemprompt = "You are a standardized patient in a clinical OSCE examination.\n" .
        "Patient Case Sheet:\n" . $assessment->patient_case . "\n\n" .
        "RULES:\n" .
        "1. Stay in character as the patient at all times.\n" .
        "2. Only reveal symptoms, history, or information when the student asks the correct clinical questions.\n" .
        "3. Do NOT volunteer information the student hasn't asked about.\n" .
        "4. If the student asks an irrelevant question, respond naturally as the patient would.\n" .
        "5. Never break character to evaluate, coach, or give medical advice.\n";
}
```

The evaluation prompt also changes — instead of evaluating academic knowledge, evaluate clinical interviewing methodology.

---

## New Files Summary

| File | Phase | Features |
|---|---|---|
| `db/upgrade.php` | 1 | All DB changes |
| `classes/integrity_manager.php` | 1 | #4, #5, #6 |
| `classes/external/update_integrity.php` | 1 | #4, #5 |
| `classes/event/attempt_started.php` | 1 | #13 |
| `classes/event/attempt_graded.php` | 1 | #13 |
| `classes/event/integrity_flagged.php` | 1 | #13 |
| `classes/event/teacher_override_applied.php` | 1 | #13 |
| `classes/preset_manager.php` | 2 | #7, #8 |
| `classes/external/save_preset.php` | 2 | #8 |
| `classes/external/get_presets.php` | 2 | #7, #8 |
| `classes/analytics_manager.php` | 2 | #3 |
| `templates/cohort_analytics.mustache` | 2 | #3 |
| `amd/src/integrity.js` | 1 | #4, #5 |
| `amd/src/voice.js` | 3 | #10, #11 |
| `amd/src/presets.js` | 2 | #7 |
| `stream.php` | 3 | #12 |
| `classes/competency_handler.php` | 4 | #15 |

## Modified Files Summary

| File | Features Touching It |
|---|---|
| `db/install.xml` | #2, #8, #10, #11, #15, #16 |
| `db/services.php` | #4, #5, #7, #8 |
| `db/access.php` | (No changes needed — existing caps suffice) |
| `classes/assessment_manager.php` | #1, #2, #9, #13, #14, #15, #16 |
| `classes/ai/provider.php` | #12 |
| `mod_form.php` | #2, #7, #8, #10, #11, #15, #16 |
| `view.php` | #2, #4, #5, #10, #11 |
| `report.php` | #1, #3, #6, #9, #13 |
| `lib.php` | #2 |
| `chat.js` | #2, #11, #12 |
| `templates/chat_view.mustache` | #2, #10, #11 |
| `templates/results_view.mustache` | #1 |
| `export.php` | #1 |
| `lang/en/aiassessment.php` | All features |
| `version.php` | Version bump |
| `styles.css` | #4, #6, #10 (mic button, integrity badges, timer) |

## Verification Plan

### Automated Tests
- `phpunit` for `integrity_manager`, `analytics_manager`, `preset_manager`, `competency_handler`
- `behat` for time window enforcement, preset selection flow, integrity badge display

### Manual Verification
- Test voice input on Chrome, Edge, Safari (Firefox has limited Web Speech API support)
- Test SSE streaming with n8n provider and core_ai provider
- Test OSCE mode with a clinical case and verify the AI stays in patient character
- Test competency auto-rating by checking the student's competency profile after grading
- Test time limit enforcement — verify auto-submit when countdown reaches zero
- Test multi-language: set course language to Spanish, verify AI examines in Spanish
