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

use advanced_testcase;
use block_iomad_company_admin\forms\{company_ccu_courses_form, company_groups_form, company_gu_courses_form};
use local_iomad\course_selector\{current_company, current_user_license};
use moodle_url;

/**
 * The courses are listed as "fullname (shortname)", to tell apart the courses which have the same name.
 *
 * @package   local_iomad
 * @copyright 2026 Eric Falcon
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\local_iomad\course_selector\company_base::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\block_iomad_company_admin\forms\company_moodleform::class)]
final class course_names_test extends advanced_testcase {

    /** @var company the company which owns the courses */
    protected company $company;

    /** @var array the two courses with the same full name */
    protected array $courses = [];

    #[\Override]
    protected function setUp(): void {
        global $CFG, $DB, $SESSION;

        parent::setUp();
        require_once($CFG->dirroot . '/course/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $generator = $this->getDataGenerator()->get_plugin_generator('local_iomad');
        $this->company = $generator->create_company();
        $SESSION->currenteditingcompany = $this->company->id;
        foreach (['SAFE-A', 'SAFE-B'] as $shortname) {
            $course = $generator->create_course((object) ['companyid' => $this->company->id]);
            // The generator ignores the names and the group mode.
            $DB->update_record('course', (object) [
                'id' => $course->id,
                'fullname' => 'Safety',
                'shortname' => $shortname,
                'groupmode' => SEPARATEGROUPS,
            ]);
            $this->courses[$shortname] = $course;
        }
    }

    /**
     * Get the names which a course selector displays.
     *
     * @param array $groups the result of find_courses()
     * @return array
     */
    protected function names(array $groups): array {
        $names = [];
        foreach ($groups as $courses) {
            foreach ($courses as $course) {
                $names[] = $course->fullname;
            }
        }
        sort($names);
        return $names;
    }

    /**
     * The selector of the courses of a company shows the short name.
     */
    public function test_company_selector(): void {
        $department = company::get_company_parentnode($this->company->id);

        $selector = new current_company('current', ['companyid' => $this->company->id, 'departmentid' => $department->id]);
        $this->assertSame(['Safety (SAFE-A)', 'Safety (SAFE-B)'], $this->names($selector->find_courses('')));
    }

    /**
     * The selector of the licensed courses of a user shows the short name.
     */
    public function test_license_selector(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        $licenseid = $DB->insert_record('local_iomad_company_licenses', (object) [
            'name' => 'License',
            'allocation' => 1,
            'validlength' => 30,
            'startdate' => time() - DAYSECS,
            'expirydate' => time() + YEARSECS,
            'used' => 1,
            'companyid' => $this->company->id,
        ]);
        $DB->insert_record('local_iomad_company_license_users', (object) [
            'licenseid' => $licenseid,
            'userid' => $user->id,
            'isusing' => 0,
            'courseid' => $this->courses['SAFE-A']->id,
            'issuedate' => time(),
        ]);

        $selector = new current_user_license('license', [
            'companyid' => $this->company->id,
            'departmentid' => 0,
            'licenseid' => $licenseid,
            'user' => $user,
        ]);
        $this->assertSame(['Safety (SAFE-A)'], $this->names($selector->find_courses('')));
    }

    /**
     * The menus of the enrolment and groups forms show the short name, except their default entry.
     */
    public function test_forms(): void {
        $context = $this->company->context ?? \context_system::instance();
        $url = new moodle_url('/');
        $companyid = $this->company->id;
        $forms = [
            'companycourses' => new company_ccu_courses_form($url, $context, $companyid, 0, [], 0),
            'courses' => new company_groups_form($url, $context, $companyid, 0),
        ];
        $menus = [];
        foreach ($forms as $property => $form) {
            $menus[] = (new \ReflectionProperty($form, $property))->getValue($form);
        }
        $menus[] = (new \ReflectionProperty(company_gu_courses_form::class, 'courses'))
            ->getValue(new company_gu_courses_form($url, $context, $companyid, 0));

        foreach ($menus as $menu) {
            $this->assertSame('Safety (SAFE-A)', $menu[$this->courses['SAFE-A']->id]);
            $this->assertSame('Safety (SAFE-B)', $menu[$this->courses['SAFE-B']->id]);
            $this->assertCount(3, $menu);
            $this->assertStringNotContainsString('(', $menu[0]);
        }
    }
}
