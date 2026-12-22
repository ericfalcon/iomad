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

namespace auth_iomadoidc;

/**
 * Tests for the unique constraint on the tokens.
 *
 * @package    auth_iomadoidc
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class token_constraint_test extends \advanced_testcase {
    /**
     * The upgrade removes the duplicates, keeps the latest tokens and adds the constraint.
     */
    public function test_upgrade_adds_constraint(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/auth/iomadoidc/db/upgrade.php');

        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $table = new \xmldb_table('auth_iomadoidc_token');
        $index = new \xmldb_index('iomadoidcuniqid_tokenresource', XMLDB_INDEX_UNIQUE, ['iomadoidcuniqid', 'tokenresource']);

        // The installation has added it.
        $this->assertTrue($dbman->index_exists($table, $index));
        $dbman->drop_index($table, $index);

        $ids = [];
        foreach (['a', 'a', 'b'] as $uniqid) {
            $record = ['iomadoidcuniqid' => $uniqid, 'tokenresource' => 'resource'];
            foreach ($DB->get_columns('auth_iomadoidc_token') as $name => $column) {
                if ($name !== 'id' && $column->not_null && !$column->has_default) {
                    $record += [$name => $column->meta_type === 'I' ? 0 : ''];
                }
            }
            $ids[] = $DB->insert_record('auth_iomadoidc_token', (object) $record);
        }

        \upgrade_auth_iomadoidc_add_token_constraint();

        $this->assertTrue($dbman->index_exists($table, $index));
        $this->assertEquals([$ids[1], $ids[2]], $DB->get_fieldset_select('auth_iomadoidc_token', 'id', '1 = 1 ORDER BY id'));
    }
}
