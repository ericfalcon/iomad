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


namespace local_abcld\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_abcld\manager;

/**
 * Web service moving a card to a week and position (drag and drop).
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class move_card extends external_api {

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
            'cardid' => new external_value(PARAM_INT, 'Card id'),
            'week' => new external_value(PARAM_INT, 'Target week, starting at 1'),
            'position' => new external_value(PARAM_INT, 'Target position in the week, starting at 0'),
        ]);
    }

    /**
     * Move a card.
     *
     * @param int $courseid
     * @param int $cardid
     * @param int $week
     * @param int $position
     * @return array
     */
    public static function execute(int $courseid, int $cardid, int $week, int $position): array {
        $params = self::validate_parameters(self::execute_parameters(),
            ['courseid' => $courseid, 'cardid' => $cardid, 'week' => $week, 'position' => $position]);
        $course = get_course($params['courseid']);
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('local/abcld:manage', $context);

        $design = manager::get_design($course);
        manager::move_card($design->id, $params['cardid'], $params['week'], $params['position']);
        return ['success' => true];
    }

    /**
     * Return structure.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the card was moved'),
        ]);
    }
}
