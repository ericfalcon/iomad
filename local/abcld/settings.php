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
 * Admin settings for local_abcld.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_abcld', get_string('pluginname', 'local_abcld'));
    $ADMIN->add('localplugins', $settings);
    $settings->add(new admin_setting_configtext('local_abcld/dominantthreshold',
        get_string('dominantthreshold', 'local_abcld'),
        get_string('dominantthreshold_desc', 'local_abcld'),
        \local_abcld\checker::DEFAULT_DOMINANT, PARAM_INT));
}
