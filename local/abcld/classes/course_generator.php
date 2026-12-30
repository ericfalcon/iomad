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
 * Turns a storyboard into course sections and hidden activities.
 *
 * Each storyboard column becomes a course section (named by the course format); each card becomes one hidden activity whose
 * module depends on the card learning type. Cards already generated are skipped.
 *
 * @package    local_abcld
 * @copyright  2026 Eric Falcon
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_generator {

    /** @var string[] Activity module used for each learning type. */
    const MODULE_MAP = [
        'acquisition' => 'page',
        'investigation' => 'page',
        'collaboration' => 'forum',
        'discussion' => 'forum',
        'practice' => 'assign',
        'production' => 'assign',
    ];

    /**
     * Generate the course structure.
     *
     * @param \stdClass $course
     * @param \stdClass $design
     * @return array ['created' => int, 'skipped' => int, 'failed' => int, 'errors' => string[]]
     */
    public static function generate(\stdClass $course, \stdClass $design): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');

        if (!manager::uses_sections($course)) {
            throw new \moodle_exception('formatnosections', 'local_abcld');
        }
        $result = ['created' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];
        $cards = manager::get_cards($design->id);
        if (!$cards) {
            return $result;
        }

        $weeks = array_unique(array_map(function ($card) {
            return (int) $card->week;
        }, $cards));
        course_create_sections_if_missing($course, range(0, max($weeks)));

        $names = manager::get_unit_names($design);
        foreach ($weeks as $week) {
            $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $week]);
            // Only name sections that the teacher has not named: otherwise the course format decides.
            if ($section && !empty($names[$week]) && trim((string) $section->name) === '') {
                course_update_section($course, $section, ['name' => $names[$week]]);
            }
        }

        foreach ($cards as $card) {
            if ($card->cmid && $DB->record_exists('course_modules', ['id' => $card->cmid, 'deletioninprogress' => 0])) {
                $result['skipped']++;
                continue;
            }
            try {
                $cmid = self::create_activity($course, $card);
                $DB->set_field('local_abcld_card', 'cmid', $cmid, ['id' => $card->id]);
                $result['created']++;
            } catch (\Throwable $e) {
                $result['failed']++;
                $result['errors'][] = get_string('generatefailed', 'local_abcld',
                    (object) ['title' => format_string($card->title), 'error' => $e->getMessage()]);
            }
        }
        rebuild_course_cache($course->id, true);
        return $result;
    }

    /**
     * Create one hidden activity from a card.
     *
     * @param \stdClass $course
     * @param \stdClass $card
     * @return int Course module id.
     */
    protected static function create_activity(\stdClass $course, \stdClass $card): int {
        global $CFG;
        require_once($CFG->libdir . '/resourcelib.php');
        require_once($CFG->dirroot . '/mod/forum/lib.php');

        $modulename = self::MODULE_MAP[$card->type];
        $intro = trim((string) $card->description) === '' ? '' : nl2br(s($card->description));
        if (trim((string) $card->objective) !== '') {
            $intro = '<p><strong>' . get_string('cardobjective', 'local_abcld') . ' :</strong> ' . s($card->objective) . '</p>' . $intro;
        }

        $info = (object) [
            'modulename' => $modulename,
            'course' => $course->id,
            'section' => (int) $card->week,
            'visible' => 0,
            'cmidnumber' => '',
            'name' => $card->title,
            'introeditor' => ['text' => $intro, 'format' => FORMAT_HTML, 'itemid' => 0],
        ];

        switch ($modulename) {
            case 'page':
                $info->content = $intro;
                $info->contentformat = FORMAT_HTML;
                $info->display = RESOURCELIB_DISPLAY_AUTO;
                $info->printintro = 0;
                $info->printlastmodified = 1;
                break;
            case 'forum':
                $info->type = 'general';
                $info->assessed = 0;
                $info->scale = 0;
                $info->forcesubscribe = FORUM_CHOOSESUBSCRIBE;
                $info->grade_forum = 0;
                break;
            case 'assign':
                foreach ([
                    'alwaysshowdescription' => 1, 'submissiondrafts' => 1, 'requiresubmissionstatement' => 0,
                    'sendnotifications' => 0, 'sendstudentnotifications' => 1, 'sendlatenotifications' => 0,
                    'duedate' => 0, 'allowsubmissionsfromdate' => 0, 'grade' => 100, 'cutoffdate' => 0,
                    'gradingduedate' => 0, 'teamsubmission' => 0, 'requireallteammemberssubmit' => 0,
                    'teamsubmissiongroupingid' => 0, 'blindmarking' => 0, 'attemptreopenmethod' => 'none',
                    'maxattempts' => -1, 'markingworkflow' => 0, 'markingallocation' => 0,
                    'activityformat' => 0, 'timelimit' => 0, 'submissionattachments' => 0,
                ] as $field => $value) {
                    $info->$field = $value;
                }
                break;
        }

        $created = create_module($info);
        return (int) $created->coursemodule;
    }
}
