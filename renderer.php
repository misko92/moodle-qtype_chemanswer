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
 * Renderer for the Chemistry answer question type.
 *
 * @package    qtype_chemanswer
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Shows the equation line: a coefficient box before each reactant, the arrow, then one box for the product side.
 *
 * @copyright  2026 Lukasz Miskowicz
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_chemanswer_renderer extends qtype_with_combined_feedback_renderer {
    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        /** @var qtype_chemanswer_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $chem = fn(string $t) => $question->format_text(s($t), FORMAT_HTML, $qa, 'question', 'questiontext', $question->id);

        if ($question->is_single_box()) {
            return $this->single_box_controls($qa, $options, $question, $response, $chem);
        }

        // One substance, with its coefficient box when it has one.
        $term = function (string $field, string $formula, bool $box) use ($qa, $options, $response, $chem) {
            $bit = '';
            if ($box) {
                $name = $qa->get_qt_field_name($field);
                $attr = ['type' => 'text', 'name' => $name, 'id' => $name, 'value' => $response[$field] ?? '',
                    'size' => 2, 'inputmode' => 'numeric', 'autocomplete' => 'off', 'spellcheck' => 'false',
                    'class' => 'form-control d-inline-block qtype_chemanswer_coef',
                    'aria-label' => get_string('coefficientfor', 'qtype_chemanswer', $formula)];
                if ($options->readonly) {
                    $attr['readonly'] = 'readonly';
                }
                $bit .= html_writer::empty_tag('input', $attr) . ' ';
            }
            $bit .= html_writer::span($chem($formula), 'qtype_chemanswer_formula');
            return html_writer::span($bit, 'qtype_chemanswer_term');
        };
        $plus = ' <span class="qtype_chemanswer_plus">+</span> ';

        $parts = [];
        foreach ($question->get_reactants() as $i => $formula) {
            $parts[] = $term('r' . $i, $formula, $question->has_reactant_boxes());
        }

        $tools = '';
        $feedbackclass = '';
        $feedbackimg = '';
        if ($options->correctness && $question->is_gradable_response($response)) {
            $fraction = $question->grade_details($response)['fraction'];
            $feedbackclass = ' ' . $this->feedback_class($fraction);
            $feedbackimg = $this->feedback_image($fraction);
        }
        if ($question->is_coefficients_only()) {
            $right = [];
            foreach ($question->get_products() as $i => $formula) {
                $right[] = $term('p' . $i, $formula, true);
            }
            $products = implode($plus, $right);
            $instructions = 'instructionscoefficients';
        } else {
            $name = $qa->get_qt_field_name('products');
            $attr = ['type' => 'text', 'name' => $name, 'id' => $name, 'value' => $response['products'] ?? '',
                'size' => 30, 'autocomplete' => 'off', 'autocapitalize' => 'off', 'autocorrect' => 'off',
                'spellcheck' => 'false',
                'class' => 'form-control d-inline-block qtype_chemanswer_products' . $feedbackclass,
                'aria-label' => get_string('productsbox', 'qtype_chemanswer')];
            if ($options->readonly) {
                $attr['readonly'] = 'readonly';
            }
            $products = html_writer::empty_tag('input', $attr);
            if (!$options->readonly) {
                $ions = str_contains($question->key_products_text(), '^');
                $tools = $this->input_tools($name, $ions ? ['^', '+', '-', '(', ')'] : ['+', '(', ')']);
            }
            $instructions = $question->has_reactant_boxes() ? 'instructionsbalance' : 'instructionsproducts';
        }
        $line = implode($plus, $parts)
            . ' <span class="qtype_chemanswer_arrow" aria-label="' . s(get_string('yields', 'qtype_chemanswer')) . '">→</span> '
            . $products . $feedbackimg;

        $out = html_writer::tag('div', $question->format_questiontext($qa), ['class' => 'qtext']);
        $out .= html_writer::start_tag('div', ['class' => 'ablock']);
        $out .= html_writer::div($line, 'qtype_chemanswer_equation') . $tools;
        $out .= html_writer::div(
            get_string($instructions, 'qtype_chemanswer'),
            'qtype_chemanswer_instructions form-text text-muted'
        );
        $out .= html_writer::end_tag('div');
        if ($qa->get_state() == question_state::$invalid) {
            $out .= html_writer::div($question->get_validation_error($response), 'validationerror');
        }
        return $out;
    }

    /**
     * Buttons for symbols that are hard to find on a tablet, and a line that shows the typed chemistry with subscripts.
     *
     * They stay hidden without JavaScript.
     *
     * @param string $id id of the box
     * @param string[] $keys the symbols
     * @param string $mode "formula" or "configuration"
     * @return string
     */
    protected function input_tools(string $id, array $keys, string $mode = 'formula'): string {
        $buttons = '';
        foreach ($keys as $key) {
            // The keyboard types the same symbols, so the Tab key skips the buttons.
            $buttons .= html_writer::tag('button', $key === '-' ? '−' : $key, ['type' => 'button', 'data-key' => $key,
                'class' => 'btn btn-outline-secondary qtype_chemanswer_key', 'tabindex' => '-1',
                'aria-label' => get_string('typesymbol', 'qtype_chemanswer', $key)]);
        }
        if ($buttons !== '') {
            $buttons = html_writer::div($buttons, 'qtype_chemanswer_keys', ['role' => 'group',
                'aria-label' => get_string('symbols', 'qtype_chemanswer')]);
        }
        $typed = html_writer::div(
            get_string('youtyped', 'qtype_chemanswer') . ' ' . html_writer::span('', '', ['data-region' => 'text']),
            'qtype_chemanswer_typed',
            ['data-region' => 'typed', 'aria-hidden' => 'true', 'hidden' => 'hidden']
        );
        $this->page->requires->js_call_amd('qtype_chemanswer/input', 'init', [$id]);
        return html_writer::div(
            $typed . $buttons,
            'qtype_chemanswer_tools',
            ['id' => $id . '_tools', 'data-mode' => $mode, 'hidden' => 'hidden']
        );
    }

    /**
     * The buttons for a question with one box.
     *
     * @param qtype_chemanswer_question $question
     * @return string[]|null null if the answer is a name
     */
    protected function single_box_keys(qtype_chemanswer_question $question): ?array {
        if ($question->is_net_ionic()) {
            return ['^', '+', '-', '→'];
        }
        // The same buttons for every conjugate, so that they do not tell whether it has a charge.
        if ($question->is_dissociation() || $question->is_conjugate()) {
            return ['^', '+', '-'];
        }
        if ($question->is_composition()) {
            return [];
        }
        if ($question->is_configuration()) {
            return match ((int)$question->balance) {
                qtype_chemanswer_question::ELEMENT => null,
                qtype_chemanswer_question::NOBLE_GAS => ['[', ']'],
                default => [],
            };
        }
        if ((int)$question->balance !== qtype_chemanswer_question::TYPE_FORMULA) {
            return null;
        }
        $compound = $question->get_compound();
        return $compound->is_ion() ? ['^', '+', '-'] : ($compound->is_hydrate() ? ['(', ')', '·'] : ['(', ')']);
    }

    /**
     * A question with one box: the given name or formula (or what is asked for), and the box.
     *
     * @param question_attempt $qa
     * @param question_display_options $options
     * @param qtype_chemanswer_question $question
     * @param array $response
     * @param callable $chem shows plain-text chemistry through the filters
     * @return string
     */
    protected function single_box_controls(
        question_attempt $qa,
        question_display_options $options,
        qtype_chemanswer_question $question,
        array $response,
        callable $chem
    ): string {
        if ($question->is_composition()) {
            $molecular = (int)$question->balance === qtype_chemanswer_question::MOLECULAR;
            $given = $label = get_string($molecular ? 'molecularformula' : 'empiricalformula', 'qtype_chemanswer');
            $instructions = 'instructionsdata';
        } else if ($question->is_conjugate()) {
            $acid = $question->get_conjugate()->is_acid();
            $given = $label = get_string($acid ? 'conjugateacid' : 'conjugatebase', 'qtype_chemanswer');
            $instructions = 'instructionsconjugate';
        } else if ($question->is_net_ionic()) {
            $given = $label = get_string('netionicequation', 'qtype_chemanswer');
            $instructions = 'instructionsnetionic';
        } else if ($question->is_dissociation()) {
            [$given] = $question->get_given_and_answer();
            $label = get_string('ionsof', 'qtype_chemanswer', $question->get_dissociation()->compound);
            $instructions = 'instructionsdissociation';
        } else if ((int)$question->balance === qtype_chemanswer_question::ELEMENT) {
            $given = $label = get_string('elementlabel', 'qtype_chemanswer');
            $instructions = 'instructionselement';
        } else if ($question->is_configuration()) {
            [$given] = $question->get_given_and_answer();
            $label = get_string('configurationfor', 'qtype_chemanswer', $given);
            $instructions = (int)$question->balance === qtype_chemanswer_question::NOBLE_GAS
                ? 'instructionsnoblegas' : 'instructionsconfiguration';
        } else {
            $formula = (int)$question->balance === qtype_chemanswer_question::TYPE_FORMULA;
            [$given] = $question->get_given_and_answer();
            $label = get_string($formula ? 'formulafor' : 'namefor', 'qtype_chemanswer', $given);
            $compound = $question->get_compound();
            $instructions = !$formula ? 'instructionsname' : ($compound->is_ion() ? 'instructionsion'
                : ($compound->is_hydrate() ? 'instructionshydrate' : 'instructionsformula'));
        }
        $colon = $question->is_dissociation() ? '' : ':';
        $name = $qa->get_qt_field_name('answer');
        $attr = ['type' => 'text', 'name' => $name, 'id' => $name, 'value' => $response['answer'] ?? '', 'size' => 30,
            'autocomplete' => 'off', 'autocapitalize' => 'off', 'autocorrect' => 'off', 'spellcheck' => 'false',
            'class' => 'form-control d-inline-block qtype_chemanswer_products',
            'aria-label' => $label];
        if ($options->readonly) {
            $attr['readonly'] = 'readonly';
        }
        $image = '';
        if ($options->correctness && $question->is_gradable_response($response)) {
            $fraction = $question->grade_details($response)['fraction'];
            $attr['class'] .= ' ' . $this->feedback_class($fraction);
            $image = $this->feedback_image($fraction);
        }
        $out = html_writer::tag('div', $question->format_questiontext($qa), ['class' => 'qtext']);
        $out .= html_writer::start_tag('div', ['class' => 'ablock']);
        $out .= html_writer::div(
            html_writer::tag('strong', $chem($given) . $colon, ['class' => 'qtype_chemanswer_given'])
                . html_writer::empty_tag('input', $attr) . $image,
            'qtype_chemanswer_equation'
        );
        $keys = $this->single_box_keys($question);
        if (!$options->readonly && $keys !== null) {
            $out .= $this->input_tools($name, $keys, $question->is_configuration() ? 'configuration' : 'formula');
        }
        $out .= html_writer::div(
            get_string($instructions, 'qtype_chemanswer'),
            'qtype_chemanswer_instructions form-text text-muted'
        );
        $out .= html_writer::end_tag('div');
        if ($qa->get_state() == question_state::$invalid) {
            $out .= html_writer::div($question->get_validation_error($response), 'validationerror');
        }
        return $out;
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        /** @var qtype_chemanswer_question $question */
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $out = '';
        if ($question->showhints && $question->is_gradable_response($response)) {
            $lines = $this->hint_lines($question->grade_details($response)['codes']);
            if ($lines) {
                $items = array_map(fn($l) => html_writer::tag('li', $question->format_text(
                    $l,
                    FORMAT_HTML,
                    $qa,
                    'question',
                    'questiontext',
                    $question->id
                )), $lines);
                $out .= html_writer::tag('ul', implode('', $items), ['class' => 'qtype_chemanswer_hints']);
            }
        }
        return $out . $this->combined_feedback($qa);
    }

    /**
     * Turns the grader's feedback codes into sentences.
     *
     * @param array $codes [['code' => ..., 'a' => [...]], ...]
     * @return string[] HTML-safe sentences
     */
    public function hint_lines(array $codes): array {
        $sm = get_string_manager();
        $out = [];
        $haspointer = in_array('case_error', array_column($codes, 'code'), true);
        foreach ($codes as $c) {
            if ($haspointer && $c['code'] === 'invalid_case') {
                continue; // The more specific case_error hint says it better.
            }
            $a = $c['a'] ?? [];
            $id = 'hint_' . $c['code'];
            if ($c['code'] === 'not_balanced') {
                $bits = [];
                foreach ($a['off'] ?? [] as $el => [$l, $r]) {
                    $bits[] = get_string('countleftright', 'qtype_chemanswer', ['element' => $el, 'left' => $l, 'right' => $r]);
                }
                if (($a['charge'][0] ?? 0) !== ($a['charge'][1] ?? 0)) {
                    $charge = ['left' => $a['charge'][0], 'right' => $a['charge'][1]];
                    $bits[] = get_string('chargeleftright', 'qtype_chemanswer', $charge);
                }
                $a = ['counts' => implode('; ', $bits)];
            } else {
                $a = array_map(fn($v) => is_scalar($v) ? s((string)$v) : '', $a);
            }
            if (!$sm->string_exists($id, 'qtype_chemanswer')) {
                $id = str_starts_with($c['code'], 'invalid_') ? 'hint_invalid' : 'hint_wrong_species';
            }
            $out[] = get_string($id, 'qtype_chemanswer', (object)$a);
        }
        return array_values(array_unique($out));
    }

    #[\Override]
    public function correct_response(question_attempt $qa) {
        /** @var qtype_chemanswer_question $question */
        $question = $qa->get_question();
        if ($question->is_single_box()) {
            $answer = $question->get_given_and_answer()[1];
            if ($question->is_configuration()) {
                $answer = preg_replace('/([spdf])(\d+)/', '$1^$2', $answer);
            }
            return get_string('correctansweris', 'qtype_chemanswer', format_text(s($answer), FORMAT_HTML, ['para' => false]));
        }
        $text = $question->format_text(
            s($question->get_right_answer_summary()),
            FORMAT_HTML,
            $qa,
            'question',
            'questiontext',
            $question->id
        );
        return get_string('correctansweris', 'qtype_chemanswer', $text);
    }

    /**
     * The choices above the report of wrong answers.
     *
     * @param moodle_url $url the page
     * @param string[] $quizzes names by id
     * @param int $quizid the chosen one, 0 for all
     * @param bool $previews are previews counted?
     * @return string
     */
    public function wrong_answers_filter(moodle_url $url, array $quizzes, int $quizid, bool $previews): string {
        $select = new single_select(
            new moodle_url($url, ['quiz' => null]),
            'quiz',
            [0 => get_string('allquizzes', 'qtype_chemanswer')] + $quizzes,
            $quizid,
            null
        );
        $select->set_label(get_string('modulename', 'quiz'));
        $link = html_writer::link(
            new moodle_url($url, ['previews' => $previews ? 0 : 1]),
            get_string($previews ? 'previewsleaveout' : 'previewsinclude', 'qtype_chemanswer')
        );
        return html_writer::tag('p', get_string('wronganswers_desc', 'qtype_chemanswer'))
            . html_writer::div($this->output->render($select), 'mb-2') . html_writer::tag('p', $link);
    }

    /**
     * The table of the report of wrong answers.
     *
     * @param array[] $rows see \qtype_chemanswer\local\wrong_answers::rows()
     * @param context $context
     * @return string
     */
    public function wrong_answers_table(array $rows, context $context): string {
        if (!$rows) {
            return $this->output->notification(get_string('wronganswersnone', 'qtype_chemanswer'), 'info', false);
        }
        $show = fn(string $html) => format_text($html, FORMAT_HTML, ['context' => $context, 'para' => false]);
        $table = new html_table();
        $table->attributes['class'] = 'generaltable';
        $table->head = [get_string('question'), get_string('studentstyped', 'qtype_chemanswer'),
            get_string('howoften', 'qtype_chemanswer'), get_string('markcolumn', 'qtype_chemanswer'),
            get_string('hintcolumn', 'qtype_chemanswer'), get_string('correctanswer', 'qtype_chemanswer')];
        $table->align = ['left', 'left', 'center', 'center', 'left', 'left'];
        foreach ($rows as $row) {
            $question = \qtype_chemanswer\local\wrong_answers::question($row);
            $response = \qtype_chemanswer\local\wrong_answers::response($row['attemptid']);
            $hints = $this->hint_lines($question->grade_details($response)['codes']);
            // Only the first paragraph: what comes after it explains how to type.
            $text = preg_replace('~</p>.*$~s', '</p>', $question->fill_placeholders((string)$question->questiontext));
            $table->data[] = [
                html_writer::div(s($question->name), 'small text-muted')
                    . format_text($text, $question->questiontextformat, ['context' => $context]),
                html_writer::tag('code', s($row['typed'])),
                get_string('timesof', 'qtype_chemanswer', ['times' => $row['times'], 'answered' => $row['answered']]),
                format_float($row['fraction'], 2),
                $show(implode('<br>', $hints)),
                $show(s($row['rightanswer'])),
            ];
        }
        return html_writer::div(html_writer::table($table), 'table-responsive');
    }
}
