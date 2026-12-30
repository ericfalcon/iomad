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

use local_abcld\types;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to add or edit a learning activity card.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class card_form extends \moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'courseid');
        $mform->setType('courseid', PARAM_INT);
        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'title', get_string('cardtitle', 'local_abcld'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', null, 'required', null, 'client');
        $mform->addRule('title', null, 'maxlength', 255, 'client');

        $mform->addElement('select', 'type', get_string('cardtype', 'local_abcld'), types::get_names());
        $mform->addHelpButton('type', 'cardtype', 'local_abcld');

        $mform->addElement('textarea', 'objective', get_string('cardobjective', 'local_abcld'),
            ['rows' => 2, 'cols' => 60]);
        $mform->setType('objective', PARAM_TEXT);
        $mform->addHelpButton('objective', 'cardobjective', 'local_abcld');

        $mform->addElement('select', 'modality', get_string('cardmodality', 'local_abcld'), types::get_modality_names());
        $mform->setDefault('modality', 'asynchronous');

        $mform->addElement('textarea', 'description', get_string('carddescription', 'local_abcld'),
            ['rows' => 5, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);

        $mform->addElement('text', 'duration', get_string('cardduration', 'local_abcld'), ['size' => 6]);
        $mform->setType('duration', PARAM_INT);
        $mform->setDefault('duration', 30);
        $mform->addHelpButton('duration', 'cardduration', 'local_abcld');

        $weeks = \local_abcld\manager::uses_weeks($this->_customdata['course']);
        $mform->addElement('text', 'week', get_string($weeks ? 'cardweek' : 'cardsection', 'local_abcld'), ['size' => 4]);
        $mform->setType('week', PARAM_INT);
        $mform->setDefault('week', 1);

        $this->add_action_buttons();
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!types::is_valid($data['type'])) {
            $errors['type'] = get_string('invalidtype', 'local_abcld');
        }
        if (!types::is_valid_modality($data['modality'])) {
            $errors['modality'] = get_string('invalidtype', 'local_abcld');
        }
        if ((int) $data['duration'] < 0 || (int) $data['duration'] > 10080) {
            $errors['duration'] = get_string('invalidduration', 'local_abcld');
        }
        if ((int) $data['week'] < 1 || (int) $data['week'] > 100) {
            $errors['week'] = get_string('invalidweek', 'local_abcld');
        }
        return $errors;
    }
}
