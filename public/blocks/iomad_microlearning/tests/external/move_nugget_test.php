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

namespace block_iomad_microlearning\external;

use core_external\external_api;

/**
 * Tests for the web service which moves the nuggets.
 *
 * @package    block_iomad_microlearning
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(move_nugget::class)]
final class move_nugget_test extends \advanced_testcase {
    /**
     * Create a thread with two nuggets.
     *
     * @return array [thread ID, first nugget ID, second nugget ID]
     */
    private function create_thread(): array {
        $this->resetAfterTest();
        $company = $this->getDataGenerator()->get_plugin_generator('local_iomad')->create_company();
        $threadid = $this->insert('block_iomad_microlearning_threads', ['companyid' => $company->id, 'name' => 'Thread']);
        $nuggetids = [];
        foreach ([0, 1] as $order) {
            $nuggetids[] = $this->insert('block_iomad_microlearning_nuggets', [
                'threadid' => $threadid,
                'name' => 'Nugget ' . $order,
                'nuggetorder' => $order,
            ]);
        }

        return [$threadid, ...$nuggetids];
    }

    /**
     * Insert a record, with a value for each of the required fields.
     *
     * @param string $table
     * @param array $record
     * @return int
     */
    private function insert(string $table, array $record): int {
        global $DB;

        foreach ($DB->get_columns($table) as $name => $column) {
            if ($name !== 'id' && $column->not_null && !$column->has_default) {
                $record += [$name => $column->meta_type === 'I' ? 0 : ''];
            }
        }
        return $DB->insert_record($table, (object) $record);
    }

    /**
     * A nugget can be moved with the arguments sent by the page.
     */
    public function test_execute(): void {
        global $DB;

        [$threadid, $first, $second] = $this->create_thread();
        $this->setAdminUser();

        $_POST['sesskey'] = sesskey();
        $result = external_api::call_external_function('block_iomad_microlearning_move_nugget', [
            'nuggetid' => $second,
            'threadid' => $threadid,
            'direction' => 'up',
        ]);
        $this->assertFalse($result['error'], json_encode($result));
        $this->assertTrue($result['data']);
        $order = $DB->get_fieldset_select('block_iomad_microlearning_nuggets', 'id', '1 = 1 ORDER BY nuggetorder');
        $this->assertEquals([$second, $first], $order);
    }

    /**
     * A user without the permission cannot move a nugget.
     */
    public function test_execute_without_permission(): void {
        [$threadid, , $second] = $this->create_thread();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\moodle_exception::class);
        move_nugget::execute($second, $threadid, 'up');
    }
}
