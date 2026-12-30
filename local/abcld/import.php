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
 * Import an ABC Scéno file into the storyboard.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/abcld:manage', $context);

$returnurl = new moodle_url('/local/abcld/index.php', ['courseid' => $courseid]);
$PAGE->set_url('/local/abcld/import.php', ['courseid' => $courseid]);
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('importtitle', 'local_abcld'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
$PAGE->navbar->add(get_string('pluginname', 'local_abcld'), $returnurl);

$design = \local_abcld\manager::get_design($course);
$form = new \local_abcld\form\import_form($PAGE->url);
$form->set_data(['courseid' => $courseid]);

if ($form->is_cancelled()) {
    redirect($returnurl);
}
$error = null;
if ($data = $form->get_data()) {
    try {
        $parsed = \local_abcld\interchange::parse((string) $form->get_file_content('file'));
        $result = \local_abcld\manager::import($design, $parsed, !empty($data->replace));
        redirect($returnurl, get_string('imported', 'local_abcld', (object) $result), null,
            \core\output\notification::NOTIFY_SUCCESS);
    } catch (\moodle_exception $e) {
        if ($e->module !== 'local_abcld') {
            throw $e;
        }
        $error = $e->getMessage();
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('importtitle', 'local_abcld'));
if ($error) {
    echo $OUTPUT->notification($error, \core\output\notification::NOTIFY_ERROR);
}
$form->display();
echo $OUTPUT->footer();
