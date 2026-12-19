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
 * Report: the most common wrong answers to Chemistry answer questions in the quizzes of a course.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_chemanswer\local\wrong_answers;

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/questionlib.php');

$id = required_param('id', PARAM_INT);
$quizid = optional_param('quiz', 0, PARAM_INT);
$previews = optional_param('previews', 0, PARAM_BOOL);

$course = get_course($id);
require_login($course);
$context = context_course::instance($course->id);
require_capability('mod/quiz:viewreports', $context);

$quizzes = wrong_answers::quizzes($course);
if (!isset($quizzes[$quizid])) {
    $quizid = 0;
}
$title = get_string('wronganswers', 'qtype_chemanswer');
$PAGE->set_url('/question/type/chemanswer/report.php', ['id' => $course->id, 'quiz' => $quizid, 'previews' => (int)$previews]);
$PAGE->set_pagelayout('report');
$PAGE->set_title($course->shortname . ': ' . $title);
$PAGE->set_heading($course->fullname);

$rows = wrong_answers::rows($quizid ? [$quizid] : array_keys($quizzes), $previews);

/** @var qtype_chemanswer_renderer $renderer */
$renderer = $PAGE->get_renderer('qtype_chemanswer');
echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo $renderer->wrong_answers_filter($PAGE->url, $quizzes, $quizid, $previews);
echo $renderer->wrong_answers_table(array_slice($rows, 0, wrong_answers::LIMIT), $context);
if (count($rows) > wrong_answers::LIMIT) {
    echo html_writer::tag('p', get_string('wronganswersmore', 'qtype_chemanswer', wrong_answers::LIMIT));
}
echo $OUTPUT->footer();
