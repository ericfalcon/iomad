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
 * Tests for the storyboard manager.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_abcld\manager
 */
final class manager_test extends \advanced_testcase {

    /**
     * Cards can be added, moved between weeks and deleted, and stats follow.
     */
    public function test_cards_and_stats(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $design = manager::get_design($course);
        $this->assertEquals($design->id, manager::get_design($course)->id);

        $id = manager::save_card($design->id, (object) [
            'title' => 'Video', 'type' => 'acquisition', 'duration' => 20, 'week' => 1]);
        manager::save_card($design->id, (object) [
            'title' => 'Forum', 'type' => 'discussion', 'duration' => 40, 'week' => 2]);

        $stats = manager::compute_stats(manager::get_cards($design->id));
        $this->assertEquals(60, $stats['total']);
        $this->assertEquals(20, $stats['weeks'][1]['types']['acquisition']);
        $this->assertEquals(40, $stats['types']['discussion']);

        manager::save_card($design->id, (object) [
            'id' => $id, 'title' => 'Video', 'type' => 'acquisition', 'duration' => 20, 'week' => 2]);
        $stats = manager::compute_stats(manager::get_cards($design->id));
        $this->assertArrayNotHasKey(1, $stats['weeks']);
        $this->assertEquals(60, $stats['weeks'][2]['total']);

        manager::delete_card($id, $design->id);
        $this->assertCount(1, manager::get_cards($design->id));
    }

    /**
     * An unknown learning type is rejected.
     */
    public function test_invalid_type(): void {
        $this->resetAfterTest();
        $design = manager::get_design($this->getDataGenerator()->create_course());
        $this->expectException(\coding_exception::class);
        manager::save_card($design->id, (object) ['title' => 'x', 'type' => 'bogus', 'duration' => 1, 'week' => 1]);
    }

    /**
     * Deleting a course removes its storyboard.
     */
    public function test_course_deleted_cleanup(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $design = manager::get_design($course);
        manager::save_card($design->id, (object) ['title' => 'x', 'type' => 'practice', 'duration' => 5, 'week' => 1]);
        delete_course($course, false);
        $this->assertFalse($DB->record_exists('local_abcld_design', ['courseid' => $course->id]));
        $this->assertEquals(0, $DB->count_records('local_abcld_card'));
    }

    /**
     * Moving a card reorders its target week and renumbers both weeks.
     */
    public function test_move_card(): void {
        global $DB;
        $this->resetAfterTest();
        $design = manager::get_design($this->getDataGenerator()->create_course());
        $mk = function (string $title, int $week) use ($design) {
            return manager::save_card($design->id, (object) [
                'title' => $title, 'type' => 'practice', 'duration' => 10, 'week' => $week]);
        };
        $a = $mk('a', 1);
        $b = $mk('b', 1);
        $c = $mk('c', 2);

        manager::move_card($design->id, $c, 1, 1);
        $titles = array_column(array_map(fn($x) => (array) $x, manager::get_cards($design->id)), 'title');
        $this->assertSame(['a', 'c', 'b'], $titles);
        $this->assertEquals(1, $DB->get_field('local_abcld_card', 'week', ['id' => $c]));

        manager::move_card($design->id, $b, 3, 99);
        $this->assertEquals(3, $DB->get_field('local_abcld_card', 'week', ['id' => $b]));
        $this->assertEquals(0, $DB->get_field('local_abcld_card', 'sortorder', ['id' => $b]));
        $this->assertEquals(1, $DB->get_field('local_abcld_card', 'sortorder', ['id' => $c]));
    }

    /**
     * The checker flags a dominant type, missing objectives and zero durations.
     */
    public function test_checker(): void {
        $this->resetAfterTest();
        $design = manager::get_design($this->getDataGenerator()->create_course());
        manager::save_card($design->id, (object) [
            'title' => 'Video', 'type' => 'acquisition', 'duration' => 90, 'week' => 1, 'objective' => 'Know X']);
        manager::save_card($design->id, (object) [
            'title' => 'Quiz', 'type' => 'practice', 'duration' => 0, 'week' => 1]);

        $advice = checker::check(manager::get_cards($design->id), 60);
        $levels = array_column($advice, 'level');
        $this->assertContains('warning', $levels);
        $messages = implode("\n", array_column($advice, 'message'));
        $this->assertStringContainsString('Quiz', $messages);

        $this->assertSame([], checker::check([], 60));
    }

    /**
     * An exported scenario can be read back, and importing twice does not duplicate cards.
     *
     * @covers \local_abcld\interchange
     */
    public function test_export_import_round_trip(): void {
        $this->resetAfterTest();
        $source = manager::get_design($this->getDataGenerator()->create_course());
        manager::save_card($source->id, (object) [
            'title' => '=Danger; "quoted"', 'type' => 'practice', 'modality' => 'inperson', 'duration' => 25,
            'week' => 2, 'objective' => "Line 1\nLine 2"]);
        $cards = manager::get_cards($source->id);

        foreach (['to_json', 'to_csv'] as $method) {
            $content = $method === 'to_json'
                ? interchange::to_json('T', $cards, [2 => 'Practise'], true)
                : interchange::to_csv($cards, [2 => 'Practise'], true);
            $parsed = interchange::parse($content);
            $this->assertCount(1, $parsed['cards']);
            $card = $parsed['cards'][0];
            $this->assertSame('=Danger; "quoted"', $card->title);
            $this->assertSame('practice', $card->type);
            $this->assertSame('inperson', $card->modality);
            $this->assertSame(25, $card->duration);
            $this->assertSame("Line 1\nLine 2", $card->objective);
            $this->assertSame(['Practise'], array_values($parsed['units']));
        }

        $target = manager::get_design($this->getDataGenerator()->create_course());
        $parsed = interchange::parse(interchange::to_json('T', $cards, [2 => 'Practise'], true));
        $this->assertEquals(1, manager::import($target, $parsed, false)['added']);
        $this->assertEquals(1, manager::import($target, $parsed, false)['skipped']);
        $this->assertCount(1, manager::get_cards($target->id));
    }

    /**
     * A spreadsheet without a title column is refused.
     *
     * @covers \local_abcld\interchange
     */
    public function test_import_without_title_column(): void {
        $this->resetAfterTest();
        $this->expectException(\moodle_exception::class);
        interchange::parse("a;b\n1;2\n");
    }

    /**
     * Unnamed columns keep their position and stay unnamed after a round trip.
     *
     * @covers \local_abcld\interchange
     */
    public function test_round_trip_unnamed_columns(): void {
        $this->resetAfterTest();
        $design = manager::get_design($this->getDataGenerator()->create_course());
        foreach ([1, 3] as $week) {
            manager::save_card($design->id, (object) [
                'title' => 'w' . $week, 'type' => 'practice', 'duration' => 5, 'week' => $week]);
        }
        $cards = manager::get_cards($design->id);
        foreach ([interchange::to_json('T', $cards, [], false), interchange::to_csv($cards, [], false)] as $content) {
            $parsed = interchange::parse($content);
            $this->assertSame([1, 3], array_column(array_map(fn($c) => (array) $c, $parsed['cards']), 'week'));
            $this->assertSame([], $parsed['units']);
        }
    }
}
