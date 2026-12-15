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
 * Administration settings for mod_aiassessment.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // Section 1: AI Provider Configuration.
    $settings->add(new admin_setting_heading(
        'mod_aiassessment/ai_settings_heading',
        get_string('settings_header_ai', 'mod_aiassessment'),
        get_string('settings_header_ai_desc', 'mod_aiassessment')
    ));

    $providers = [
        'default' => get_string('provider_default', 'mod_aiassessment'),
        'core_ai' => get_string('provider_core_ai', 'mod_aiassessment'),
        'aihub'   => get_string('provider_aihub', 'mod_aiassessment'),
        'n8n'     => get_string('provider_n8n', 'mod_aiassessment'),
    ];

    $settings->add(new admin_setting_configselect(
        'mod_aiassessment/provider',
        get_string('provider', 'mod_aiassessment'),
        get_string('provider_desc', 'mod_aiassessment'),
        'default',
        $providers
    ));

    $fallbackoptions = [
        1 => get_string('fallback_enabled', 'mod_aiassessment'),
        0 => get_string('fallback_disabled', 'mod_aiassessment'),
    ];

    $settings->add(new admin_setting_configselect(
        'mod_aiassessment/coreai_fallback',
        get_string('coreai_fallback', 'mod_aiassessment'),
        get_string('coreai_fallback_desc', 'mod_aiassessment'),
        1,
        $fallbackoptions
    ));

    // n8n Webhook Settings.
    $settings->add(new admin_setting_heading(
        'mod_aiassessment/n8n_settings_heading',
        get_string('n8n_settings', 'mod_aiassessment'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'mod_aiassessment/n8n_webhook_url',
        get_string('n8n_webhook_url', 'mod_aiassessment'),
        get_string('n8n_webhook_url_desc', 'mod_aiassessment'),
        '',
        PARAM_URL
    ));

    $settings->add(new admin_setting_configpasswordunmask(
        'mod_aiassessment/n8n_auth_token',
        get_string('n8n_auth_token', 'mod_aiassessment'),
        get_string('n8n_auth_token_desc', 'mod_aiassessment'),
        ''
    ));

    $settings->add(new admin_setting_configtext(
        'mod_aiassessment/n8n_header_name',
        get_string('n8n_header_name', 'mod_aiassessment'),
        get_string('n8n_header_name_desc', 'mod_aiassessment'),
        'Authorization',
        PARAM_ALPHANUMEXT
    ));

    $settings->add(new admin_setting_configtext(
        'mod_aiassessment/n8n_timeout',
        get_string('n8n_timeout', 'mod_aiassessment'),
        get_string('n8n_timeout_desc', 'mod_aiassessment'),
        '45',
        PARAM_INT
    ));

    // Section 2: Activity Defaults.
    $settings->add(new admin_setting_heading(
        'mod_aiassessment/defaults_heading',
        get_string('settings_header_defaults', 'mod_aiassessment'),
        ''
    ));

    $endingmodes = [
        'student_submit' => get_string('ending_student_submit', 'mod_aiassessment'),
        'fixed_turns'    => get_string('ending_fixed_turns', 'mod_aiassessment'),
        'ai_driven'      => get_string('ending_ai_driven', 'mod_aiassessment'),
    ];

    $settings->add(new admin_setting_configselect(
        'mod_aiassessment/default_ending_mode',
        get_string('default_ending_mode', 'mod_aiassessment'),
        get_string('default_ending_mode_desc', 'mod_aiassessment'),
        'student_submit',
        $endingmodes
    ));

    $settings->add(new admin_setting_configtext(
        'mod_aiassessment/default_min_turns',
        get_string('default_min_turns', 'mod_aiassessment'),
        get_string('default_min_turns_desc', 'mod_aiassessment'),
        '3',
        PARAM_INT
    ));

    $settings->add(new admin_setting_configtext(
        'mod_aiassessment/default_max_turns',
        get_string('default_max_turns', 'mod_aiassessment'),
        get_string('default_max_turns_desc', 'mod_aiassessment'),
        '8',
        PARAM_INT
    ));

    // Section 3: Pro Edition Information (Admin Settings Only).
    $settings->add(new admin_setting_heading(
        'mod_aiassessment/pro_upgrade_heading',
        get_string('pro_upgrade_heading', 'mod_aiassessment'),
        get_string('pro_upgrade_desc', 'mod_aiassessment')
    ));
}
