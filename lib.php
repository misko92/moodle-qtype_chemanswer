<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Serve question files for the Chemistry answer question type.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Checks file access for Chemistry answer questions.
 *
 * @param stdClass $course course settings object
 * @param stdClass $cm course module object
 * @param stdClass $context context object
 * @param string $filearea file area
 * @param array $args extra arguments
 * @param bool $forcedownload whether or not force download
 * @param array $options additional options affecting the file serving
 * @return bool
 */
function qtype_chemanswer_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $CFG;
    require_once($CFG->libdir . '/questionlib.php');
    question_pluginfile($course, $context, 'qtype_chemanswer', $filearea, $args, $forcedownload, $options);
}

/**
 * Adds the report of wrong answers to the reports of a course.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function qtype_chemanswer_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    if (!has_capability('mod/quiz:viewreports', $context)) {
        return;
    }
    $reports = $navigation->find('coursereports', navigation_node::TYPE_CONTAINER);
    if ($reports) {
        $reports->add(
            get_string('wronganswers', 'qtype_chemanswer'),
            new moodle_url('/question/type/chemanswer/report.php', ['id' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'qtype_chemanswer_wronganswers',
            new pix_icon('i/report', '')
        );
    }
}
