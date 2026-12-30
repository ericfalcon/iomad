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


namespace local_abcld\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Upload form for an ABC Scéno file.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class import_form extends \moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);

        $mform->addElement('filepicker', 'file', get_string('importfile', 'local_abcld'), null,
            ['accepted_types' => ['.json', '.csv'], 'maxbytes' => 2 * 1024 * 1024]);
        $mform->addRule('file', null, 'required');
        $mform->addHelpButton('file', 'importfile', 'local_abcld');

        $mform->addElement('advcheckbox', 'replace', get_string('importreplace', 'local_abcld'),
            get_string('importreplacedesc', 'local_abcld'));

        $this->add_action_buttons(true, get_string('import', 'local_abcld'));
    }
}
