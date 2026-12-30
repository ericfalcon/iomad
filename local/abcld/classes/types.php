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


namespace local_abcld;

/**
 * The six ABC Learning Design learning types.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class types {

    /** @var string[] Type keys, in the canonical ABC LD order. */
    const ALL = ['acquisition', 'collaboration', 'discussion', 'investigation', 'practice', 'production'];

    /** @var string[] Delivery modalities. */
    const MODALITIES = ['inperson', 'synchronous', 'asynchronous'];

    /**
     * Whether the given key is a valid modality.
     *
     * @param string $modality
     * @return bool
     */
    public static function is_valid_modality(string $modality): bool {
        return in_array($modality, self::MODALITIES, true);
    }

    /**
     * Localised modality names indexed by key.
     *
     * @return string[]
     */
    public static function get_modality_names(): array {
        $names = [];
        foreach (self::MODALITIES as $modality) {
            $names[$modality] = get_string('modality_' . $modality, 'local_abcld');
        }
        return $names;
    }

    /**
     * Whether the given key is a valid learning type.
     *
     * @param string $type
     * @return bool
     */
    public static function is_valid(string $type): bool {
        return in_array($type, self::ALL, true);
    }

    /**
     * Localised names indexed by type key.
     *
     * @return string[]
     */
    public static function get_names(): array {
        $names = [];
        foreach (self::ALL as $type) {
            $names[$type] = get_string('type_' . $type, 'local_abcld');
        }
        return $names;
    }
}
