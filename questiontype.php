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
 * Question type class for the Chemistry answer question type.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');
require_once($CFG->dirroot . '/question/type/chemanswer/question.php');

/**
 * The Chemistry answer question type: students type chemistry, graded by its chemistry.
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_chemanswer extends question_type {
    /** @var string[] The settings stored with the key, in the options table. */
    const SETTINGS = ['keyequation', 'balance', 'speciesweight', 'notlowestcredit', 'showhints'];

    #[\Override]
    public function extra_question_fields() {
        return array_merge(['qtype_chemanswer_options'], self::SETTINGS, [
            'correctfeedback', 'correctfeedbackformat', 'partiallycorrectfeedback', 'partiallycorrectfeedbackformat',
            'incorrectfeedback', 'incorrectfeedbackformat', 'shownumcorrect',
        ]);
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_combined_feedback($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_combined_feedback($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    #[\Override]
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        foreach (['balance', 'speciesweight', 'notlowestcredit', 'showhints'] as $f) {
            if (isset($fromform->$f)) {
                $this->set_default_value($f, $fromform->$f);
            }
        }
    }

    #[\Override]
    public function save_question_options($question) {
        global $DB;
        $context = $question->context;
        $options = $DB->get_record('qtype_chemanswer_options', ['questionid' => $question->id]);
        if (!$options) {
            $options = (object)['questionid' => $question->id, 'keyequation' => '', 'correctfeedback' => '',
                'partiallycorrectfeedback' => '', 'incorrectfeedback' => ''];
            $options->id = $DB->insert_record('qtype_chemanswer_options', $options);
        }
        $options->keyequation = trim($question->keyequation);
        $options->balance = min(max((int)($question->balance ?? 1), 0), qtype_chemanswer_question::COEFFICIENTS_ONLY);
        $options->speciesweight = $question->speciesweight ?? 0.5;
        $options->notlowestcredit = $question->notlowestcredit ?? 0.5;
        $options->showhints = isset($question->showhints) ? (empty($question->showhints) ? 0 : 1) : 1;
        $options = $this->save_combined_feedback_helper($options, $question, $context);
        $DB->update_record('qtype_chemanswer_options', $options);
        $this->save_hints($question);
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        foreach (self::SETTINGS as $f) {
            $question->$f = $questiondata->options->$f;
        }
        $this->initialise_combined_feedback($question, $questiondata);
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    #[\Override]
    public function get_possible_responses($questiondata) {
        return [$questiondata->id => [
            'right' => new question_possible_response(get_string('correctanswer', 'qtype_chemanswer'), 1),
            'partial' => new question_possible_response(get_string('partiallycorrect', 'question'), 0.5),
            'wrong' => new question_possible_response(get_string('incorrect', 'question'), 0),
            '' => question_possible_response::no_response(),
        ]];
    }

    #[\Override]
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (!isset($data['@']['type']) || $data['@']['type'] !== 'chemanswer') {
            return false;
        }
        $qo = $format->import_headers($data);
        $qo->qtype = 'chemanswer';
        $qo->keyequation = $format->getpath($data, ['#', 'keyequation', 0, '#'], '', true);
        $qo->balance = (int)$format->getpath($data, ['#', 'balance', 0, '#'], 1);
        $qo->speciesweight = (float)$format->getpath($data, ['#', 'speciesweight', 0, '#'], 0.5);
        $qo->notlowestcredit = (float)$format->getpath($data, ['#', 'notlowestcredit', 0, '#'], 0.5);
        $qo->showhints = (int)$format->getpath($data, ['#', 'showhints', 0, '#'], 1);
        $format->import_combined_feedback($qo, $data, false);
        $format->import_hints($qo, $data, false, false, $format->get_format($qo->questiontextformat));
        return $qo;
    }

    #[\Override]
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $o = $question->options;
        $out = '    <keyequation>' . $format->xml_escape($o->keyequation) . "</keyequation>\n";
        foreach (['balance', 'speciesweight', 'notlowestcredit', 'showhints'] as $f) {
            $out .= "    <$f>" . $format->xml_escape((string)(0 + $o->$f)) . "</$f>\n";
        }
        $out .= $format->write_combined_feedback($o, $question->id, $question->contextid);
        return $out;
    }
}
