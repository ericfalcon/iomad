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
 * ABC Learning Design storyboard for a course.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$cardid = optional_param('id', 0, PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($courseid);
require_capability('local/abcld:view', $context);
$canmanage = has_capability('local/abcld:manage', $context);

$url = new moodle_url('/local/abcld/index.php', ['courseid' => $courseid]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_course($course);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('pluginname', 'local_abcld'));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$design = \local_abcld\manager::get_design($course);

if ($action === 'delete' && $cardid) {
    require_capability('local/abcld:manage', $context);
    $card = \local_abcld\manager::get_card($cardid, $design->id);
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        \local_abcld\manager::delete_card($card->id, $design->id);
        redirect($url, get_string('carddeleted', 'local_abcld'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmdelete', 'local_abcld', format_string($card->title)),
        new moodle_url($url, ['action' => 'delete', 'id' => $card->id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $url
    );
    echo $OUTPUT->footer();
    exit;
}

if ($action === 'generate') {
    require_capability('local/abcld:manage', $context);
    if (!\local_abcld\manager::uses_sections($course)) {
        throw new moodle_exception('formatnosections', 'local_abcld', $url);
    }
    require_capability('moodle/course:manageactivities', $context);
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        $result = \local_abcld\course_generator::generate($course, $design);
        foreach ($result['errors'] as $error) {
            \core\notification::add($error, \core\output\notification::NOTIFY_WARNING);
        }
        redirect(new moodle_url('/course/view.php', ['id' => $courseid]),
            get_string('generated', 'local_abcld', (object) $result),
            null, \core\output\notification::NOTIFY_INFO);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('generateconfirm', 'local_abcld') . html_writer::tag('p', get_string('generatehelp', 'local_abcld'),
            ['class' => 'text-muted small']),
        new moodle_url($url, ['action' => 'generate', 'confirm' => 1, 'sesskey' => sesskey()]),
        $url
    );
    echo $OUTPUT->footer();
    exit;
}

$PAGE->requires->css('/local/abcld/styles.css');

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', 'local_abcld'));
echo html_writer::tag('p', get_string('intro', 'local_abcld'), ['class' => 'text-muted']);

$cards = \local_abcld\manager::get_cards($design->id);
$renderable = new \local_abcld\output\storyboard($course, $cards, $canmanage,
    \local_abcld\manager::get_unit_names($design));
echo $OUTPUT->render_from_template('local_abcld/storyboard', $renderable->export_for_template($OUTPUT));

echo $OUTPUT->footer();
