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
 * Tests for the course generator.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_abcld\course_generator
 */
final class course_generator_test extends \advanced_testcase {

    /**
     * Every learning type produces a hidden activity, and a second run creates nothing.
     */
    public function test_generate(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        foreach (['weeks', 'topics'] as $format) {
            $course = $this->getDataGenerator()->create_course(['format' => $format, 'numsections' => 1]);
            $design = manager::get_design($course);
            foreach (types::ALL as $index => $type) {
                manager::save_card($design->id, (object) [
                    'title' => 'Card ' . $type, 'type' => $type, 'duration' => 10, 'week' => 1 + $index % 3,
                    'description' => 'Do <this> & that', 'objective' => 'Know it']);
            }
            $DB->set_field('local_abcld_design', 'unitnames', json_encode([2 => 'Practise']), ['id' => $design->id]);
            $design = manager::get_design($course);

            $result = course_generator::generate($course, $design);
            $this->assertSame([], $result['errors']);
            $this->assertEquals(6, $result['created']);

            $modinfo = get_fast_modinfo($course);
            $this->assertCount(6, $modinfo->get_cms());
            foreach ($modinfo->get_cms() as $cm) {
                $this->assertEquals(0, $cm->visible);
            }
            $this->assertCount(2, $modinfo->get_instances_of('page'));
            $this->assertCount(2, $modinfo->get_instances_of('forum'));
            $this->assertCount(2, $modinfo->get_instances_of('assign'));
            $this->assertSame('Practise', $modinfo->get_section_info(2)->name);

            $again = course_generator::generate($course, $design);
            $this->assertEquals(0, $again['created']);
            $this->assertEquals(6, $again['skipped']);
        }
    }

    /**
     * The HTML used for the PDF export escapes card content.
     */
    public function test_pdf_html(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $design = manager::get_design($course);
        manager::save_card($design->id, (object) [
            'title' => 'A <b>bold</b> one', 'type' => 'practice', 'duration' => 10, 'week' => 1]);
        $html = pdf_export::html($course, $design, manager::get_cards($design->id));
        $this->assertStringContainsString('&lt;b&gt;bold', $html);
    }
}
