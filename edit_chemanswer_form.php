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
 * Editing form for the Chemistry answer question type.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_chemanswer\local\composition;
use qtype_chemanswer\local\configuration;
use qtype_chemanswer\local\conjugate;
use qtype_chemanswer\local\dissociation;
use qtype_chemanswer\local\grader;
use qtype_chemanswer\local\namer;
use qtype_chemanswer\local\net_ionic;
use qtype_chemanswer\local\parse_exception;
use qtype_chemanswer\local\parser;

/**
 * Editing form: the key equation, products only or balanced, partial credit and feedback.
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_chemanswer_edit_form extends question_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        $mform->addElement('header', 'keyhdr', get_string('keyheader', 'qtype_chemanswer'));
        $mform->setExpanded('keyhdr');
        $mform->addElement(
            'textarea',
            'keyequation',
            get_string('keyequation', 'qtype_chemanswer'),
            ['rows' => 8, 'cols' => 70, 'class' => 'qtype_chemanswer_keys', 'spellcheck' => 'false']
        );
        $mform->setType('keyequation', PARAM_RAW_TRIMMED);
        $mform->addRule('keyequation', null, 'required', null, 'client');
        $mform->addHelpButton('keyequation', 'keyequation', 'qtype_chemanswer');

        $mform->addElement('select', 'balance', get_string('balance', 'qtype_chemanswer'), [
            1 => get_string('balanceyes', 'qtype_chemanswer'),
            0 => get_string('balanceno', 'qtype_chemanswer'),
            qtype_chemanswer_question::COEFFICIENTS_ONLY => get_string('balanceonly', 'qtype_chemanswer'),
            qtype_chemanswer_question::TYPE_FORMULA => get_string('typeformula', 'qtype_chemanswer'),
            qtype_chemanswer_question::TYPE_NAME => get_string('typename', 'qtype_chemanswer'),
            qtype_chemanswer_question::EMPIRICAL => get_string('empirical', 'qtype_chemanswer'),
            qtype_chemanswer_question::MOLECULAR => get_string('molecular', 'qtype_chemanswer'),
            qtype_chemanswer_question::CONFIGURATION => get_string('configuration', 'qtype_chemanswer'),
            qtype_chemanswer_question::NOBLE_GAS => get_string('noblegas', 'qtype_chemanswer'),
            qtype_chemanswer_question::LAST_SUBLEVEL => get_string('lastsublevel', 'qtype_chemanswer'),
            qtype_chemanswer_question::ELEMENT => get_string('element', 'qtype_chemanswer'),
            qtype_chemanswer_question::DISSOCIATION => get_string('dissociation', 'qtype_chemanswer'),
            qtype_chemanswer_question::NET_IONIC => get_string('netionic', 'qtype_chemanswer'),
            qtype_chemanswer_question::CONJUGATE => get_string('conjugate', 'qtype_chemanswer'),
        ]);
        $mform->setDefault('balance', $this->get_default_value('balance', 1));
        $mform->addHelpButton('balance', 'balance', 'qtype_chemanswer');

        $shares = [];
        foreach ([0.25, 0.5, 0.75] as $v) {
            $shares["$v"] = ($v * 100) . '%';
        }
        $mform->addElement('select', 'speciesweight', get_string('speciesweight', 'qtype_chemanswer'), $shares);
        $mform->setDefault('speciesweight', $this->get_default_value('speciesweight', '0.5'));
        $mform->addHelpButton('speciesweight', 'speciesweight', 'qtype_chemanswer');
        $mform->hideIf('speciesweight', 'balance', 'in', [0, 2, 3, 4, 5, 6, 7, 8, 9, 10]);

        $credit = ['0' => '0%'] + $shares + ['1' => '100%'];
        $mform->addElement('select', 'notlowestcredit', get_string('notlowestcredit', 'qtype_chemanswer'), $credit);
        $mform->setDefault('notlowestcredit', $this->get_default_value('notlowestcredit', '0.5'));
        $mform->addHelpButton('notlowestcredit', 'notlowestcredit', 'qtype_chemanswer');
        $mform->hideIf('notlowestcredit', 'balance', 'in', [0, 3, 4, 5, 6, 7, 8, 9, 10]);

        $mform->addElement('selectyesno', 'showhints', get_string('showhints', 'qtype_chemanswer'));
        $mform->setDefault('showhints', $this->get_default_value('showhints', 1));
        $mform->addHelpButton('showhints', 'showhints', 'qtype_chemanswer');

        $this->add_combined_feedback_fields(false);
        $this->add_interactive_settings();
    }

    #[\Override]
    protected function data_preprocessing($question) {
        $question = parent::data_preprocessing($question);
        if (isset($question->options)) {
            foreach (['keyequation', 'balance', 'showhints'] as $f) {
                $question->$f = $question->options->$f;
            }
            // Match the menu keys: "0.5", not "0.5000000".
            $question->speciesweight = (string)(0 + $question->options->speciesweight);
            $question->notlowestcredit = (string)(0 + $question->options->notlowestcredit);
        }
        $question = $this->data_preprocessing_combined_feedback($question, false);
        return $this->data_preprocessing_hints($question);
    }

    #[\Override]
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $versions = qtype_chemanswer_question::split_versions($data['keyequation'] ?? '');
        if (!$versions) {
            $errors['keyequation'] = get_string('required');
            return $errors;
        }
        $bad = [];
        $seen = [];
        foreach ($versions as $i => $v) {
            $problems = [];
            try {
                $mode = (int)($data['balance'] ?? 1);
                if ($mode === qtype_chemanswer_question::CONJUGATE) {
                    $problems = array_map(
                        fn($p) => get_string($p['code'], 'qtype_chemanswer'),
                        (new conjugate($v['equation']))->problems()
                    );
                } else if ($mode === qtype_chemanswer_question::NET_IONIC) {
                    $problems = array_map(
                        fn($p) => get_string($p['code'], 'qtype_chemanswer'),
                        (new net_ionic($v['equation']))->problems()
                    );
                } else if ($mode === qtype_chemanswer_question::DISSOCIATION) {
                    $problems = array_map(
                        fn($p) => get_string($p['code'], 'qtype_chemanswer'),
                        (new dissociation($v['equation']))->problems()
                    );
                } else if ($mode >= qtype_chemanswer_question::CONFIGURATION) {
                    $problems = array_map(
                        fn($p) => get_string($p['code'], 'qtype_chemanswer'),
                        (new configuration($v['equation'], $mode - qtype_chemanswer_question::CONFIGURATION))->problems()
                    );
                } else if ($mode >= qtype_chemanswer_question::EMPIRICAL) {
                    $problems = array_map(
                        fn($p) => get_string($p['code'], 'qtype_chemanswer'),
                        (new composition($v['equation'], $mode === qtype_chemanswer_question::MOLECULAR))->problems()
                    );
                } else if ($mode >= qtype_chemanswer_question::TYPE_FORMULA) {
                    $problems = array_map(
                        fn($p) => get_string($p['code'], 'qtype_chemanswer'),
                        (new namer($v['equation']))->problems()
                    );
                } else {
                    $grader = new grader($v['equation'], ['balance' => !empty($data['balance'])]);
                    $problems = array_map(fn($p) => get_string($p['code'], 'qtype_chemanswer'), $grader->key_problems());
                    if ((int)($data['balance'] ?? 1) === qtype_chemanswer_question::COEFFICIENTS_ONLY) {
                        $arrowparts = explode('→', parser::tidy($v['equation']));
                        if (count(grader::alternatives($v['equation'])) > 1 || grader::is_nr($arrowparts[1] ?? '')) {
                            $problems[] = get_string('key_coefficients_one', 'qtype_chemanswer');
                        } else if ($grader->key_all_ones()) {
                            $problems[] = get_string('key_all_ones', 'qtype_chemanswer');
                        }
                    }
                }
            } catch (parse_exception $e) {
                $own = ['pair', 'data', 'configuration', 'dissociation', 'net_ionic', 'conjugate'];
                $problems[] = in_array($e->errorcode, $own, true)
                    ? get_string('key_' . $e->errorcode, 'qtype_chemanswer')
                    : get_string('key_unreadable', 'qtype_chemanswer', s($e->getMessage()));
            }
            $flat = preg_replace('/\s+/', '', $v['equation']);
            if (isset($seen[$flat])) {
                $problems[] = get_string('key_repeated', 'qtype_chemanswer', $seen[$flat]);
            }
            $seen[$flat] = $i + 1;
            if ($problems) {
                $bad[] = get_string('key_line', 'qtype_chemanswer', ['line' => $i + 1, 'equation' => s($v['equation']),
                    'problems' => implode(' ', $problems)]);
            }
        }
        if ($bad) {
            $errors['keyequation'] = implode('<br>', $bad);
        }
        return $errors;
    }

    #[\Override]
    public function qtype() {
        return 'chemanswer';
    }
}
