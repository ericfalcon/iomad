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

namespace local_iomad;

use block_iomad_company_admin\forms\company_users_licenses_form;

/**
 * Removing a licensed course from a user, with the form.
 *
 * @package   local_iomad
 * @category  test
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\current_user_license_course_selector::class)]
final class license_removal_test extends \advanced_testcase {
    /**
     * The course which is displayed is removed from the user, and only from this user.
     */
    public function test_remove_license_from_user(): void {
        global $CFG, $DB, $SESSION;

        require_once($CFG->dirroot . '/blocks/iomad_company_admin/lib.php');
        $this->resetAfterTest();
        $this->redirectEmails();
        $this->setAdminUser();

        $companyid = $DB->insert_record('company', (object) [
            'name' => 'Company A',
            'shortname' => 'A',
            'city' => 'Lyon',
            'country' => 'FR',
            'category' => $this->getDataGenerator()->create_category()->id,
        ]);
        $departmentid = $DB->insert_record('department', (object) [
            'name' => 'Department of A',
            'shortname' => 'A',
            'company' => $companyid,
            'parent' => 0,
        ]);
        $SESSION->currenteditingcompany = $companyid;

        // Two courses with a license, because a single course is handled apart.
        $licenseid = $DB->insert_record('companylicense', (object) [
            'name' => 'License',
            'allocation' => 10,
            'humanallocation' => 10,
            'validlength' => 30,
            'startdate' => time() - DAYSECS,
            'expirydate' => time() + YEARSECS,
            'used' => 2,
            'companyid' => $companyid,
        ]);
        $courses = [$this->getDataGenerator()->create_course(), $this->getDataGenerator()->create_course()];
        foreach ($courses as $course) {
            $DB->insert_record('companylicense_courses', (object) ['licenseid' => $licenseid, 'courseid' => $course->id]);
        }
        $courseid = $courses[0]->id;

        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        foreach ([$user, $other] as $member) {
            $DB->insert_record('company_users', (object) [
                'companyid' => $companyid,
                'userid' => $member->id,
                'departmentid' => $departmentid,
            ]);
        }
        $allocation = [
            'licenseid' => $licenseid,
            'isusing' => 0,
            'licensecourseid' => $courseid,
            'issuedate' => time(),
        ];
        $allocationid = $DB->insert_record('companylicense_users', (object) ($allocation + ['userid' => $user->id]));
        $otherid = $DB->insert_record('companylicense_users', (object) ($allocation + ['userid' => $other->id]));

        // Select the course which the page displays, and remove it.
        $selector = new \current_user_license_course_selector('currentcourses', [
            'companyid' => $companyid,
            'departmentid' => $departmentid,
            'licenseid' => $licenseid,
            'user' => $user,
        ]);
        $displayed = array_merge(...array_values(array_map('array_values', $selector->find_courses(''))));
        $this->assertCount(1, $displayed);
        $_POST = [
            '_qf__' . str_replace('\\', '_', company_users_licenses_form::class) => 1,
            'sesskey' => sesskey(),
            'remove' => 1,
            'currentcourses' => [$displayed[0]->id],
        ];
        $context = \core\context\company::instance($companyid);
        $form = new company_users_licenses_form(new \moodle_url('/'), $context, $companyid, $departmentid, $user->id, $licenseid);
        $form->process();
        $_POST = [];

        $this->assertFalse($DB->record_exists('companylicense_users', ['id' => $allocationid]));
        $this->assertTrue($DB->record_exists('companylicense_users', ['id' => $otherid]));
    }
}
