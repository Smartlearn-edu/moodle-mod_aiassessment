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

namespace mod_aiassessment\ai;

/**
 * Unified AI provider abstraction for mod_aiassessment.
 *
 * Routes text generation requests through local_aihub, Moodle core_ai, or n8n webhook.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider {
    /**
     * Generates text using the configured AI provider with fallback support.
     *
     * @param string $systemprompt The system prompt (instructions, rubric, context).
     * @param string $userprompt The user's input / question / transcript.
     * @param int $contextid Context ID for core_ai.
     * @param int $userid User ID requesting the action.
     * @param string $description Action description for logs.
     * @return array{success: bool, response: string}
     */
    public static function generate_text(
        string $systemprompt,
        string $userprompt,
        int $contextid,
        int $userid,
        string $description = 'AI Assessment'
    ): array {
        $selectedprovider = get_config('mod_aiassessment', 'provider') ?: 'default';

        // Provider mode: Strict Core AI.
        if ($selectedprovider === 'core_ai') {
            return static::call_core_ai($systemprompt, $userprompt, $contextid, $userid);
        }

        // Provider mode: Strict AI Hub.
        if ($selectedprovider === 'aihub') {
            if (static::is_aihub_available()) {
                return static::call_aihub($systemprompt, $userprompt, $description);
            }
            return [
                'success'  => false,
                'response' => get_string('error_aihub_required', 'mod_aiassessment'),
            ];
        }

        // Provider mode: n8n Webhook.
        if ($selectedprovider === 'n8n') {
            $n8nresult = static::call_n8n($systemprompt, $userprompt, $contextid, $userid, $description);
            if (!empty($n8nresult['success'])) {
                return $n8nresult;
            }

            // Check if Core AI fallback on failure is enabled.
            $fallback = get_config('mod_aiassessment', 'coreai_fallback');
            $fallbackenabled = ($fallback !== false) ? (bool)$fallback : true;
            if (!$fallbackenabled) {
                return $n8nresult;
            }
            return static::call_core_ai($systemprompt, $userprompt, $contextid, $userid);
        }

        // Auto-detect / Priority order:
        // 1. AI Hub if installed.
        if (static::is_aihub_available()) {
            $aihubresult = static::call_aihub($systemprompt, $userprompt, $description);
            if (!empty($aihubresult['success'])) {
                return $aihubresult;
            }
        }

        // 2. Moodle Core AI subsystem fallback.
        $fallbacksetting = get_config('mod_aiassessment', 'coreai_fallback');
        $fallbackenabled = ($fallbacksetting !== false) ? (bool)$fallbacksetting : true;

        if ($fallbackenabled) {
            return static::call_core_ai($systemprompt, $userprompt, $contextid, $userid);
        }

        return [
            'success'  => false,
            'response' => get_string('error_ai_service', 'mod_aiassessment', 'No active AI provider configured.'),
        ];
    }

    /**
     * Checks whether local_aihub plugin is installed and available.
     *
     * @return bool
     */
    public static function is_aihub_available(): bool {
        return class_exists('\local_aihub\ai');
    }

    /**
     * Route request through local_aihub.
     *
     * @param string $systemprompt System prompt.
     * @param string $userprompt User prompt.
     * @param string $description Description for admin logs.
     * @return array{success: bool, response: string}
     */
    private static function call_aihub(
        string $systemprompt,
        string $userprompt,
        string $description
    ): array {
        try {
            $result = \local_aihub\ai::generate_text(
                $systemprompt,
                $userprompt,
                false,
                'mod_aiassessment',
                $description
            );

            if (!empty($result['success'])) {
                return [
                    'success'  => true,
                    'response' => (string)($result['data'] ?? ''),
                ];
            }

            return [
                'success'  => false,
                'response' => (string)($result['message'] ?? 'AI Hub returned an unknown error.'),
            ];
        } catch (\Throwable $e) {
            return [
                'success'  => false,
                'response' => $e->getMessage(),
            ];
        }
    }

    /**
     * Route request through Moodle core_ai subsystem (Moodle 4.5+).
     *
     * @param string $systemprompt System prompt.
     * @param string $userprompt User prompt.
     * @param int $contextid Moodle context ID.
     * @param int $userid Requesting user ID.
     * @return array{success: bool, response: string}
     */
    private static function call_core_ai(
        string $systemprompt,
        string $userprompt,
        int $contextid,
        int $userid
    ): array {
        global $DB;

        if (!class_exists('\core_ai\manager')) {
            return [
                'success'  => false,
                'response' => get_string('error_ai_service', 'mod_aiassessment', 'Moodle Core AI subsystem is not available on this version.'),
            ];
        }

        $fullprompt = $systemprompt;
        if (!empty($userprompt)) {
            $fullprompt .= "\n\n" . $userprompt;
        }

        try {
            $action  = new \core_ai\aiactions\generate_text($contextid, $userid, $fullprompt);
            $manager = class_exists('\core\di') ? \core\di::get(\core_ai\manager::class) : new \core_ai\manager($DB);
            $result  = $manager->process_action($action);

            if ($result->get_success()) {
                $responsedata = $result->get_response_data();
                return [
                    'success'  => true,
                    'response' => $responsedata['generatedcontent'] ?? '',
                ];
            }

            return [
                'success'  => false,
                'response' => $result->get_errormessage(),
            ];
        } catch (\Throwable $e) {
            return [
                'success'  => false,
                'response' => $e->getMessage(),
            ];
        }
    }

    /**
     * Route request to an external n8n automation webhook.
     *
     * @param string $systemprompt System prompt.
     * @param string $userprompt User prompt.
     * @param int $contextid Context ID.
     * @param int $userid User ID.
     * @param string $description Description.
     * @return array{success: bool, response: string}
     */
    private static function call_n8n(
        string $systemprompt,
        string $userprompt,
        int $contextid,
        int $userid,
        string $description
    ): array {
        $webhookurl = get_config('mod_aiassessment', 'n8n_webhook_url');
        if (empty($webhookurl)) {
            return [
                'success'  => false,
                'response' => get_string('error_n8n_not_configured', 'mod_aiassessment'),
            ];
        }

        $token = get_config('mod_aiassessment', 'n8n_auth_token');
        $headername = get_config('mod_aiassessment', 'n8n_header_name') ?: 'Authorization';
        $timeout = (int)get_config('mod_aiassessment', 'n8n_timeout');
        if ($timeout <= 0) {
            $timeout = 45;
        }

        $headers = [
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
        ];

        if (!empty($token)) {
            if (strcasecmp($headername, 'Authorization') === 0 && !str_starts_with($token, 'Bearer ')) {
                $headers[$headername] = 'Bearer ' . $token;
            } else {
                $headers[$headername] = $token;
            }
        }

        $fullprompt = $systemprompt;
        if (!empty($userprompt)) {
            $fullprompt .= "\n\n" . $userprompt;
        }

        $payload = [
            'system_prompt' => $systemprompt,
            'user_prompt'   => $userprompt,
            'prompt'        => $fullprompt,
            'context_id'    => $contextid,
            'user_id'       => $userid,
            'action'        => $description,
            'timestamp'     => time(),
        ];

        try {
            $client = new \core\http_client([
                'timeout' => $timeout,
                'headers' => $headers,
            ]);

            $response = $client->post($webhookurl, [
                'json' => $payload,
            ]);

            $statuscode = $response->getStatusCode();
            $body = (string)$response->getBody();

            if ($statuscode < 200 || $statuscode >= 300) {
                return [
                    'success'  => false,
                    'response' => get_string('error_n8n_request_failed', 'mod_aiassessment', 'HTTP ' . $statuscode),
                ];
            }

            $decoded = json_decode($body, true);
            if (is_array($decoded)) {
                if (isset($decoded['response']) && is_string($decoded['response'])) {
                    return ['success' => true, 'response' => $decoded['response']];
                }
                if (isset($decoded['output']) && is_string($decoded['output'])) {
                    return ['success' => true, 'response' => $decoded['output']];
                }
                if (isset($decoded['text']) && is_string($decoded['text'])) {
                    return ['success' => true, 'response' => $decoded['text']];
                }
                if (isset($decoded['content']) && is_string($decoded['content'])) {
                    return ['success' => true, 'response' => $decoded['content']];
                }
                if (isset($decoded['message']) && is_string($decoded['message'])) {
                    return ['success' => true, 'response' => $decoded['message']];
                }
                if (isset($decoded['error'])) {
                    $errormsg = is_string($decoded['error']) ? $decoded['error'] : json_encode($decoded['error']);
                    return ['success' => false, 'response' => $errormsg];
                }
            }

            $trimmedbody = trim($body);
            if (!empty($trimmedbody)) {
                return ['success' => true, 'response' => $trimmedbody];
            }

            return [
                'success'  => false,
                'response' => get_string('error_n8n_invalid_response', 'mod_aiassessment'),
            ];
        } catch (\Throwable $e) {
            return [
                'success'  => false,
                'response' => get_string('error_n8n_request_failed', 'mod_aiassessment', $e->getMessage()),
            ];
        }
    }
}
