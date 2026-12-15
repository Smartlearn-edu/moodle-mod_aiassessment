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

namespace mod_aiassessment\extractor;

/**
 * Text extraction utility for reference documents attached to an AI assessment.
 *
 * Supports DOCX, PDF, and plain text files.
 *
 * @package     mod_aiassessment
 * @copyright   2025 Mohammad Nabil <mohammad@smartlearn.education>
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class document_extractor {
    /** Max characters to extract to preserve LLM token window. */
    const MAX_EXTRACT_CHARS = 40000;

    /**
     * Extracts text from the primary reference file in an assessment context.
     *
     * @param int $contextid Module context ID.
     * @return string Extracted text content or empty string.
     */
    public static function extract_context_text(int $contextid): string {
        $fs = get_file_storage();
        $files = $fs->get_area_files(
            $contextid,
            'mod_aiassessment',
            'reference_files',
            0,
            'timemodified DESC',
            false
        );

        if (empty($files)) {
            return '';
        }

        $file = reset($files);
        return static::extract_file_text($file);
    }

    /**
     * Extracts text from a specific stored_file.
     *
     * @param \stored_file $file Stored file instance.
     * @return string Extracted text content.
     */
    public static function extract_file_text(\stored_file $file): string {
        $cache = \cache::make('mod_aiassessment', 'document_text');
        $cachekey = $file->get_contenthash();
        $cached = $cache->get($cachekey);
        if ($cached !== false) {
            return (string)$cached;
        }

        $filename = strtolower($file->get_filename());
        $ext = pathinfo($filename, PATHINFO_EXTENSION);

        $text = '';
        switch ($ext) {
            case 'docx':
                $text = static::extract_docx($file);
                break;
            case 'pdf':
                $text = static::extract_pdf($file);
                break;
            case 'txt':
            default:
                $text = $file->get_content();
                break;
        }

        $text = trim($text);
        if (mb_strlen($text) > self::MAX_EXTRACT_CHARS) {
            $text = mb_substr($text, 0, self::MAX_EXTRACT_CHARS) . "\n\n[Reference document truncated due to length]";
        }

        $cache->set($cachekey, $text);
        return $text;
    }

    /**
     * Extracts plain text from a DOCX file using ZipArchive.
     *
     * @param \stored_file $file Stored file instance.
     * @return string Extracted text.
     */
    protected static function extract_docx(\stored_file $file): string {
        if (!class_exists('\ZipArchive')) {
            return '';
        }

        $tempdir = make_request_directory();
        $tempfile = $tempdir . '/' . $file->get_contenthash() . '.docx';
        $file->copy_content_to($tempfile);

        $zip = new \ZipArchive();
        if ($zip->open($tempfile) !== true) {
            return '';
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if ($xml === false) {
            return '';
        }

        // Convert XML paragraph endings to double line breaks.
        $xml = str_replace('</w:p>', "\n\n", $xml);
        $xml = str_replace('</w:tr>', "\n", $xml);
        $xml = str_replace('</w:tc>', "\t", $xml);

        $text = html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
        // Normalize whitespace.
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }

    /**
     * Extracts text from a PDF file using pdftotext if available, with stream fallback.
     *
     * @param \stored_file $file Stored file instance.
     * @return string Extracted text.
     */
    protected static function extract_pdf(\stored_file $file): string {
        global $CFG;

        // Prefer system pdftotext binary for full Unicode/CID/RTL PDF support.
        $pdftotextbin = null;
        if (!empty($CFG->pathtopdftotext) && is_executable($CFG->pathtopdftotext)) {
            $pdftotextbin = $CFG->pathtopdftotext;
        } else if (is_executable('/usr/bin/pdftotext')) {
            $pdftotextbin = '/usr/bin/pdftotext';
        }

        if ($pdftotextbin !== null && function_exists('exec')) {
            $tempdir = make_request_directory();
            $tempfile = $tempdir . '/' . $file->get_contenthash() . '.pdf';
            $file->copy_content_to($tempfile);

            $output = [];
            $returncode = 0;
            $cmd = escapeshellcmd($pdftotextbin) . ' -enc UTF-8 ' . escapeshellarg($tempfile) . ' -';
            @exec($cmd, $output, $returncode);
            if ($returncode === 0 && !empty($output)) {
                $extracted = trim(implode("\n", $output));
                if ($extracted !== '') {
                    return $extracted;
                }
            }
        }

        $content = $file->get_content();
        if (empty($content)) {
            return '';
        }

        // Basic PDF text stream parser without external dependencies.
        $text = '';
        if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]+endstream/s', $content, $matches)) {
            foreach ($matches[1] as $stream) {
                // Try decompressing flate-encoded streams.
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = $stream;
                }

                // Extract text operators: (Text) Tj or [(T)10(ext)] TJ.
                if (preg_match_all('/\((.*?)\)\s*Tj/s', $decoded, $tjmatches)) {
                    $text .= implode(' ', $tjmatches[1]) . "\n";
                } else if (preg_match_all('/\[(.*?)\]\s*TJ/s', $decoded, $tjmatches)) {
                    foreach ($tjmatches[1] as $tj) {
                        if (preg_match_all('/\((.*?)\)/s', $tj, $submatches)) {
                            $text .= implode('', $submatches[1]) . ' ';
                        }
                    }
                    $text .= "\n";
                }
            }
        }

        $text = trim($text);
        if ($text === '') {
            debugging(
                'mod_aiassessment: Could not extract readable text from PDF "' . $file->get_filename() . '".',
                DEBUG_DEVELOPER
            );
        }

        return $text;
    }
}
