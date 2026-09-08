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
 * Backup task for mod_aiassessment.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/aiassessment/backup/moodle2/backup_aiassessment_stepslib.php');

/**
 * Activity backup task for mod_aiassessment.
 */
class backup_aiassessment_activity_task extends backup_activity_task {
    /**
     * Define (add) particular settings this activity can have.
     */
    protected function define_my_settings(): void {
        // No particular settings for this activity.
    }

    /**
     * Define (add) particular steps this activity can have.
     */
    protected function define_my_steps(): void {
        $this->add_step(new backup_aiassessment_activity_structure_step('aiassessment_structure', 'aiassessment.xml'));
    }

    /**
     * Encodes content links for portability.
     *
     * @param string $content Content to encode.
     * @return string Encoded content.
     */
    public static function encode_content_links($content): string {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, '/');

        // Link to activity view by cm id.
        $search = '/(' . $base . '\/mod\/aiassessment\/view\.php\?id\=)([0-9]+)/';
        $content = preg_replace($search, '$@AIASSESSMENTVIEWBYID*$2@$', $content);

        return $content;
    }
}
