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

namespace qtype_chemanswer\local;

use question_bank;

/**
 * Finds the most common wrong answers to Chemistry answer questions in quizzes.
 *
 * Only counts; it never says who typed an answer.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wrong_answers {
    /** @var int Most rows that are shown. */
    const LIMIT = 100;

    /**
     * Quizzes of a course whose reports this user can see.
     *
     * @param \stdClass $course
     * @return string[] names by quiz id
     */
    public static function quizzes(\stdClass $course): array {
        $out = [];
        foreach (get_fast_modinfo($course)->get_instances_of('quiz') as $cm) {
            if ($cm->uservisible && has_capability('mod/quiz:viewreports', $cm->context)) {
                $out[$cm->instance] = $cm->get_formatted_name();
            }
        }
        return $out;
    }

    /**
     * The wrong and partly right answers, the most common ones first.
     *
     * @param int[] $quizids
     * @param bool $previews count teachers' previews too?
     * @return array[] ['questionid', 'variant', 'attemptid' => one question attempt with this answer, 'typed', 'rightanswer',
     *         'times', 'answered' => answers to the same version of the question, 'fraction']
     */
    public static function rows(array $quizids, bool $previews = false): array {
        global $DB;
        if (!$quizids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($quizids, SQL_PARAMS_NAMED);
        $sql = "SELECT qa.id, qa.questionid, qa.variant, qa.rightanswer, qa.responsesummary, s.fraction, v.questionbankentryid
                  FROM {quiz_attempts} a
                  JOIN {question_attempts} qa ON qa.questionusageid = a.uniqueid
                  JOIN {question} q ON q.id = qa.questionid AND q.qtype = 'chemanswer'
                  JOIN {question_versions} v ON v.questionid = q.id
                  JOIN {question_attempt_steps} s ON s.questionattemptid = qa.id AND s.sequencenumber = (
                       SELECT MAX(s2.sequencenumber) FROM {question_attempt_steps} s2 WHERE s2.questionattemptid = qa.id)
                 WHERE a.quiz $in AND a.state = 'finished' AND qa.responsesummary IS NOT NULL AND s.fraction IS NOT NULL"
            . ($previews ? '' : ' AND a.preview = 0') . ' ORDER BY qa.id';
        $answered = [];
        $rows = [];
        $records = $DB->get_recordset_sql($sql, $params);
        foreach ($records as $r) {
            // The right answer is part of it, because an edited question can have other versions.
            $version = "$r->questionbankentryid|$r->variant|$r->rightanswer";
            $answered[$version] = ($answered[$version] ?? 0) + 1;
            if ($r->fraction >= 0.999999) {
                continue;
            }
            $id = $version . '|' . preg_replace('/\s+/', '', $r->responsesummary);
            $rows[$id] ??= ['version' => $version, 'typed' => $r->responsesummary, 'times' => 0];
            $rows[$id]['times']++;
            // The newest attempt has the newest version of the question.
            $rows[$id] = ['questionid' => (int)$r->questionid, 'variant' => (int)$r->variant, 'attemptid' => (int)$r->id,
                'rightanswer' => (string)$r->rightanswer, 'fraction' => (float)$r->fraction] + $rows[$id];
        }
        $records->close();
        usort($rows, fn($x, $y) => [$y['times'], $x['version'], $x['typed']] <=> [$x['times'], $y['version'], $y['typed']]);
        return array_map(function ($row) use ($answered) {
            $row['answered'] = $answered[$row['version']];
            unset($row['version']);
            return $row;
        }, $rows);
    }

    /**
     * The question of a row, with the right version chosen.
     *
     * @param array $row one of rows()
     * @return \qtype_chemanswer_question
     */
    public static function question(array $row): \qtype_chemanswer_question {
        $question = question_bank::load_question($row['questionid']);
        $question->start_attempt(new \question_attempt_step(), $row['variant']);
        return $question;
    }

    /**
     * The boxes of one question attempt, as the student left them.
     *
     * @param int $attemptid id of the question attempt
     * @return string[] by name
     */
    public static function response(int $attemptid): array {
        global $DB;
        $data = $DB->get_records_sql(
            "SELECT d.id, d.name, d.value
               FROM {question_attempt_step_data} d
               JOIN {question_attempt_steps} s ON s.id = d.attemptstepid
              WHERE s.questionattemptid = ?
           ORDER BY s.sequencenumber, d.id",
            [$attemptid]
        );
        $out = [];
        foreach ($data as $d) {
            // Names with a sign in front belong to the question engine.
            if (preg_match('/^[a-z]/', $d->name)) {
                $out[$d->name] = $d->value;
            }
        }
        return $out;
    }
}
