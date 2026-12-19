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

namespace qtype_chemanswer;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use qtype_chemanswer\local\wrong_answers;

/**
 * Tests for the report of wrong answers.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(wrong_answers::class)]
final class wrong_answers_test extends \advanced_testcase {
    public function test_rows(): void {
        global $CFG, $PAGE;
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $quiz = $generator->create_module('quiz', ['course' => $course->id, 'questionsperpage' => 0, 'sumgrades' => 1]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category();
        $question = $questions->create_question('chemanswer', 'netionic', ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);

        $answers = ['Ag^+ + Cl^- -> AgCl', 'Ag+ + Cl- -> AgCl', 'Ag+ + Cl-  ->  AgCl', 'Ag^+ -> AgCl', ''];
        foreach ($answers as $answer) {
            $student = $generator->create_and_enrol($course);
            $this->setUser($student);
            $settings = quiz_settings::create($quiz->id, $student->id);
            $quba = \question_engine::make_questions_usage_by_activity('mod_quiz', $settings->get_context());
            $quba->set_preferred_behaviour('deferredfeedback');
            $now = time();
            $attempt = quiz_create_attempt($settings, 1, false, $now, false, $student->id);
            quiz_start_new_attempt($settings, $quba, $attempt, 1, $now, [], [1 => 1]);
            quiz_attempt_save_started($settings, $quba, $attempt);
            $object = quiz_attempt::create($attempt->id);
            $object->process_submitted_actions($now, false, [1 => ['answer' => $answer]]);
            $object = quiz_attempt::create($attempt->id);
            $object->process_submit($now, false);
            $object->process_grade_submission($now);
        }

        $this->setAdminUser();
        $this->assertSame([(int)$quiz->id], array_keys(wrong_answers::quizzes($course)));
        $rows = wrong_answers::rows([$quiz->id]);
        $this->assertCount(2, $rows);
        $this->assertSame([2, 1], array_column($rows, 'times'));
        $this->assertSame([4, 4], array_column($rows, 'answered'));
        $this->assertStringContainsString('Ag^+ -> AgCl', $rows[1]['typed']);
        $response = wrong_answers::response($rows[1]['attemptid']);
        $this->assertSame('Ag^+ -> AgCl', $response['answer']);
        $this->assertEqualsWithDelta(
            $rows[1]['fraction'],
            wrong_answers::question($rows[1])->grade_details($response)['fraction'],
            1e-5
        );
        $this->assertSame([], wrong_answers::rows([]));
        $html = $PAGE->get_renderer('qtype_chemanswer')->wrong_answers_table($rows, \context_course::instance($course->id));
        $this->assertStringContainsString('2 of 4', $html);
        $this->assertStringContainsString('AgNO3 and NaCl', $html);
    }
}
