<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.


/**
 * Download the storyboard as CSV, JSON or PDF.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');

$courseid = required_param('courseid', PARAM_INT);
$format = required_param('format', PARAM_ALPHA);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/abcld:view', $context);

$design = \local_abcld\manager::get_design($course);
$cards = \local_abcld\manager::get_cards($design->id);
$units = \local_abcld\manager::get_unit_names($design);
$weekly = \local_abcld\manager::uses_weeks($course);
$filename = clean_filename('abc-' . $course->shortname) ?: 'abc-storyboard';

switch ($format) {
    case 'csv':
        send_file(\local_abcld\interchange::to_csv($cards, $units, $weekly), $filename . '.csv', 0, 0, true, true, 'text/csv');
        break;
    case 'json':
        send_file(\local_abcld\interchange::to_json($design->name, $cards, $units, $weekly), $filename . '.json', 0, 0,
            true, true, 'application/json');
        break;
    case 'pdf':
        \local_abcld\pdf_export::send($course, $design, $cards, $filename . '.pdf');
        break;
    default:
        throw new moodle_exception('invalidparameter', 'debug');
}
