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

namespace block_iomad_learningpath\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the privacy provider of the learning paths.
 *
 * @package    block_iomad_learningpath
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /**
     * Assign two users to a learning path.
     *
     * @return array [first user, second user]
     */
    private function create_data(): array {
        global $DB;

        $this->resetAfterTest();
        $pathid = $DB->insert_record('block_iomad_learningpath', (object) [
            'companyid' => 1,
            'name' => 'Path',
            'description' => '',
            'timecreated' => time(),
            'timeupdated' => time(),
        ]);
        $users = [$this->getDataGenerator()->create_user(), $this->getDataGenerator()->create_user()];
        foreach ($users as $index => $user) {
            $DB->insert_record('block_iomad_learningpath_users', (object) ['pathid' => $pathid, 'userid' => $user->id]);
            $DB->insert_record('block_iomad_learningpath_competency_templates', (object) [
                'templateid' => $index + 1,
                'pathid' => $pathid,
                'timecreated' => time(),
                'timemodified' => time(),
                'usermodified' => $user->id,
            ]);
        }

        return $users;
    }

    /**
     * Check that only the data of the second user is left.
     *
     * @param \stdClass $user2
     */
    private function assert_only_user_left(\stdClass $user2): void {
        global $DB;

        $this->assertEquals([$user2->id], $DB->get_fieldset_select('block_iomad_learningpath_users', 'userid', '1 = 1'));
        $modifiers = $DB->get_fieldset_select('block_iomad_learningpath_competency_templates', 'usermodified', '1 = 1 ORDER BY templateid');
        $this->assertEquals([0, $user2->id], $modifiers);
    }

    /**
     * The context and the user are found, and the data is exported.
     */
    public function test_find_and_export(): void {
        [$user1] = $this->create_data();
        $context = \context_user::instance($user1->id);

        $this->assertEquals([$context->id], provider::get_contexts_for_userid($user1->id)->get_contextids());
        $otheruser = $this->getDataGenerator()->create_user();
        $this->assertEmpty(provider::get_contexts_for_userid($otheruser->id)->get_contextids());

        $userlist = new userlist($context, 'block_iomad_learningpath');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$user1->id], $userlist->get_userids());

        provider::export_user_data(new approved_contextlist($user1, 'block_iomad_learningpath', [$context->id]));
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'block_iomad_learningpath')]);
        $this->assertCount(1, $data->learningpaths);
        $this->assertCount(1, $data->templates);
    }

    /**
     * Each of the ways to delete only deletes the data of the requested user.
     */
    public function test_delete_data_for_user(): void {
        [$user1, $user2] = $this->create_data();
        $context = \context_user::instance($user1->id);
        provider::delete_data_for_user(new approved_contextlist($user1, 'block_iomad_learningpath', [$context->id]));
        $this->assert_only_user_left($user2);
    }

    /**
     * Each of the ways to delete only deletes the data of the requested user.
     */
    public function test_delete_data_for_users(): void {
        [$user1, $user2] = $this->create_data();
        $context = \context_user::instance($user1->id);
        provider::delete_data_for_users(new approved_userlist($context, 'block_iomad_learningpath', [$user1->id]));
        $this->assert_only_user_left($user2);
    }

    /**
     * Each of the ways to delete only deletes the data of the requested user.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        [$user1, $user2] = $this->create_data();
        provider::delete_data_for_all_users_in_context(\context_system::instance());
        provider::delete_data_for_all_users_in_context(\context_user::instance($user1->id));
        $this->assert_only_user_left($user2);
    }
}
